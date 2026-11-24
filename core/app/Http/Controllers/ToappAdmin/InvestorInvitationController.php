<?php

namespace App\Http\Controllers\ToappAdmin;

use App\Models\InvestorInvitation;
use App\Services\Investor\InvitationService;
use App\Support\AdminAudit;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class InvestorInvitationController extends Controller
{
    public function index(Request $request)
    {
        $invitations = InvestorInvitation::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = '%' . $request->search . '%';
                $q->where(function ($inner) use ($search) {
                    $inner->where('email', 'like', $search)
                        ->orWhere('name', 'like', $search)
                        ->orWhere('code', 'like', $search);
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $resendCount = InvestorInvitation::where('status', InvestorInvitation::STATUS_RESEND_REQUESTED)->count();

        return view('toapp_admin.investor.invitations.index', [
            'pageTitle' => 'Investor Invitations',
            'invitations' => $invitations,
            'resendCount' => $resendCount,
        ]);
    }

    public function store(Request $request, InvitationService $invitations)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $invitation = $invitations->create($data['name'], $data['email'], Auth::guard('admin')->user());

        AdminAudit::record('investor.invitation_created', $invitation, [
            'email' => $invitation->email,
        ]);

        return back()->with('status', 'Invitation created and code emailed to ' . $invitation->email . '.');
    }

    public function import(Request $request, InvitationService $invitations)
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $handle = fopen($request->file('csv')->getRealPath(), 'r');
        abort_unless($handle, 422, 'Could not read CSV.');

        $created = 0;
        $errors = [];
        $rowNum = 0;
        $admin = Auth::guard('admin')->user();

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if ($rowNum === 1 && isset($row[0]) && preg_match('/name/i', $row[0])) {
                continue;
            }
            $name = trim((string) ($row[0] ?? ''));
            $email = trim((string) ($row[1] ?? ''));
            if ($name === '' && $email === '') {
                continue;
            }
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Row {$rowNum}: invalid name/email";
                continue;
            }
            try {
                $invitations->create($name, $email, $admin);
                $created++;
            } catch (\Throwable $e) {
                $errors[] = "Row {$rowNum}: " . $e->getMessage();
            }
        }
        fclose($handle);

        $message = "Imported {$created} invitation(s).";
        if ($errors) {
            $message .= ' Issues: ' . implode('; ', array_slice($errors, 0, 5));
        }

        return back()->with('status', $message);
    }

    public function resend(InvestorInvitation $invitation, InvitationService $invitations)
    {
        $invitations->resend($invitation, Auth::guard('admin')->user());

        AdminAudit::record('investor.invitation_resent', $invitation, [
            'email' => $invitation->email,
        ]);

        return back()->with('status', 'New code sent to ' . $invitation->email . '.');
    }

    public function revoke(InvestorInvitation $invitation)
    {
        abort_if($invitation->status === InvestorInvitation::STATUS_USED, 422, 'Already used.');

        $invitation->update(['status' => InvestorInvitation::STATUS_REVOKED]);

        AdminAudit::record('investor.invitation_revoked', $invitation, [
            'email' => $invitation->email,
        ]);

        return back()->with('status', 'Invitation revoked.');
    }
}
