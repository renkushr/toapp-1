<?php

namespace App\Http\Controllers\User;

use App\Constants\Status;
use App\Http\Controllers\Controller;
use App\Lib\FormProcessor;
use App\Models\AdminNotification;
use App\Models\Transaction;
use App\Models\Withdrawal;
use App\Models\WithdrawMethod;
use App\Services\WithdrawBalanceService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WithdrawController extends Controller
{
    protected function makeWithdrawSummary($withdraw, $userData = null)
    {
        $summaryValue = null;

        if ($userData) {
            foreach ((array) $userData as $field) {
                if (($field->type ?? null) === 'file') {
                    continue;
                }

                $value = $field->value ?? null;
                if (is_array($value)) {
                    $value = implode(', ', $value);
                }

                if ($value) {
                    $summaryValue = $value;
                    break;
                }
            }
        }

        return [
            'method_name'   => $withdraw->method->name,
            'summary_value' => $summaryValue,
            'amount'        => $withdraw->amount,
            'final_amount'  => $withdraw->final_amount,
            'currency'      => $withdraw->currency,
        ];
    }

    public function withdrawMoney(WithdrawBalanceService $withdrawBalance)
    {
        $user = auth()->user();
        $withdrawMethod = WithdrawMethod::active()->get();
        $pageTitle = 'Withdraw Money';
        $paypal = WithdrawMethod::active()->where('id','=',1)->get();
        $bank = WithdrawMethod::active()->where('id','=',54)->get();
        $withdrawSummary = $withdrawBalance->summaryFor($user);

        return view('Template::user.withdraw.methods', compact('pageTitle','withdrawMethod','paypal','bank', 'withdrawSummary'));
    }

    public function withdrawStore(Request $request, WithdrawBalanceService $withdrawBalance)
    {
        $request->validate([
            'method_code' => 'required',
            'amount' => 'required|numeric'
        ]);
        $method = WithdrawMethod::where('id', $request->method_code)->active()->firstOrFail();
        $user = auth()->user();

        $eligibility = $withdrawBalance->canWithdraw($user, (float) $request->amount);
        if (!$eligibility['ok']) {
            $notify[] = ['error', $eligibility['message']];
            return back()->withNotify($notify)->withInput($request->all());
        }

        if ($request->amount < $method->min_limit) {
            $notify[] = ['error', 'Your requested amount is smaller than minimum amount'];
            return back()->withNotify($notify)->withInput($request->all());
        }
        if ($request->amount > $method->max_limit) {
            $notify[] = ['error', 'Your requested amount is larger than maximum amount'];
            return back()->withNotify($notify)->withInput($request->all());
        }

        if ($request->amount > $user->balance) {
            $notify[] = ['error', 'Insufficient balance for withdrawal'];
            return back()->withNotify($notify)->withInput($request->all());
        }


        $charge = $method->fixed_charge + ($request->amount * $method->percent_charge / 100);
        $afterCharge = $request->amount - $charge;

        if ($afterCharge <= 0) {
            $notify[] = ['error', 'Withdraw amount must be sufficient for charges'];
            return back()->withNotify($notify)->withInput($request->all());
        }

        $finalAmount = $afterCharge * $method->rate;

        $withdraw = new Withdrawal();
        $withdraw->method_id = $method->id; // wallet method ID
        $withdraw->user_id = $user->id;
        $withdraw->amount = $request->amount;
        $withdraw->currency = $method->currency;
        $withdraw->rate = $method->rate;
        $withdraw->charge = $charge;
        $withdraw->final_amount = $finalAmount;
        $withdraw->after_charge = $afterCharge;
        $withdraw->trx = getTrx();
        $withdraw->save();
        session()->put('wtrx', $withdraw->trx);
        return to_route('user.withdraw.preview');
    }

    public function withdrawPreview()
    {
        $withdraw = Withdrawal::with('method','user')->where('trx', session()->get('wtrx'))->where('status', Status::PAYMENT_INITIATE)->orderBy('id','desc')->firstOrFail();
        $pageTitle = 'Withdraw Preview';
        return view('Template::user.withdraw.preview', compact('pageTitle','withdraw'));
    }




    public function withdrawSubmit(Request $request, WithdrawBalanceService $withdrawBalance)
    {
        $withdraw = Withdrawal::with('method','user')->where('trx', session()->get('wtrx'))->where('status', Status::PAYMENT_INITIATE)->orderBy('id','desc')->firstOrFail();

        $method = $withdraw->method;
        if ($method->status == Status::DISABLE) {
            abort(404);
        }

        $formData = @$method->form->form_data ?? [];
        $user = $withdraw->user ?? auth()->user();

        $formProcessor = new FormProcessor();
        $validationRule = $formProcessor->valueValidation($formData);

        if (!empty($formData)) {
            $request->validate($validationRule);
            $userData = $formProcessor->processFormData($request, $formData);
        } else {
            if (!$user->hasPayoutSetup()) {
                $notify[] = ['error', 'Please save your payout details before withdrawing.'];
                return to_route('user.bank.setting')->withNotify($notify);
            }

            if (!$user->payoutMethodMatches($method->name)) {
                $notify[] = ['error', 'Your saved payout method does not match the selected withdrawal method.'];
                return back()->withNotify($notify)->withInput($request->all());
            }

            $userData = $user->payoutInformationPayload();
        }

        if ($user->ts) {
            $response = verifyG2fa($user,$request->authenticator_code);
            if (!$response) {
                $notify[] = ['error', 'Wrong verification code'];
                return back()->withNotify($notify)->withInput($request->all());
            }
        }

        // Lock the user and the withdrawal so two sessions cannot both pass the
        // balance check, or submit the same withdrawal twice.
        $result = DB::transaction(function () use ($withdraw, $userData, $withdrawBalance) {
            $user = User::whereKey($withdraw->user_id)->lockForUpdate()->firstOrFail();
            $locked = Withdrawal::whereKey($withdraw->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->status !== Status::PAYMENT_INITIATE) {
                return ['ok' => false, 'message' => 'This withdrawal has already been submitted.'];
            }

            $eligibility = $withdrawBalance->canWithdraw($user, (float) $locked->amount);
            if (!$eligibility['ok']) {
                return $eligibility;
            }

            $locked->status = Status::PAYMENT_PENDING;
            $locked->withdraw_information = $userData;
            $locked->save();

            $user->balance -= $locked->amount;
            $user->save();

            $transaction = new Transaction();
            $transaction->user_id = $locked->user_id;
            $transaction->amount = $locked->amount;
            $transaction->post_balance = $user->balance;
            $transaction->charge = $locked->charge;
            $transaction->trx_type = '-';
            $transaction->details = 'Withdraw request via ' . $withdraw->method->name;
            $transaction->trx = $locked->trx;
            $transaction->remark = 'withdraw';
            $transaction->save();

            return ['ok' => true, 'user' => $user];
        });

        if (!$result['ok']) {
            $notify[] = ['error', $result['message']];
            return back()->withNotify($notify)->withInput($request->all());
        }

        $user = $result['user'];
        $withdraw->refresh();

        $adminNotification = new AdminNotification();
        $adminNotification->user_id = $user->id;
        $adminNotification->title = 'New withdraw request from '.$user->username;
        $adminNotification->click_url = urlPath('admin.withdraw.data.details',$withdraw->id);
        $adminNotification->save();

        notify($user, 'WITHDRAW_REQUEST', [
            'method_name' => $withdraw->method->name,
            'method_currency' => $withdraw->currency,
            'method_amount' => showAmount($withdraw->final_amount,currencyFormat:false),
            'amount' => showAmount($withdraw->amount,currencyFormat:false),
            'charge' => showAmount($withdraw->charge,currencyFormat:false),
            'rate' => showAmount($withdraw->rate,currencyFormat:false),
            'trx' => $withdraw->trx,
            'post_balance' => showAmount($user->balance,currencyFormat:false),
        ]);

        session()->flash('withdraw_summary', $this->makeWithdrawSummary($withdraw, $userData));
        $notify[] = ['success', 'Withdraw request sent successfully'];
        return to_route('user.withdrawsuccess');
    }

    public function withdrawLog(Request $request)
    {
        $pageTitle = "Withdrawal Log";
        $withdraws = Withdrawal::where('user_id', auth()->id())->where('status', '!=', Status::PAYMENT_INITIATE);
        if ($request->search) {
            $withdraws = $withdraws->where('trx',$request->search);
        }
        $withdraws = $withdraws->with('method')->orderBy('id','desc')->paginate(getPaginate());
        return view('Template::user.withdraw.log', compact('pageTitle','withdraws'));
    }
}
