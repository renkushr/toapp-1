<?php

namespace App\Services;

use App\Models\AgentApplication;
use Carbon\Carbon;

/**
 * HTML bodies for automated recruitment emails (To-App / Tonkow Tek LLP).
 */
class AgentRecruitmentMail
{
    public function __construct(private AgentMailService $mail)
    {
    }

    public function applicationReceived(AgentApplication $application): void
    {
        $email = $this->recipientEmail($application);
        $this->mail->send(
            $email,
            $this->mailName($application),
            'Application Received | To-App Agent Opportunities',
            $this->wrap($this->mailFirstName($application), '
                <p>Thank you for your interest in joining To-App as an Insurance Agent.</p>
                <p>We are pleased to confirm that your application has been successfully received. Our recruitment team is currently reviewing your submitted information, insurance license credentials, and supporting documents.</p>
                <p>Once the review is complete, qualified applicants will receive a separate email with an interview invitation.</p>
                <p>If any additional information or documentation is required, our team will contact you directly.</p>
                <p>We appreciate your interest in joining To-App and look forward to connecting with you.</p>
            ')
        );
    }

    public function interviewInvitation(
        AgentApplication $application,
        Carbon $interviewAt,
        string $confirmUrl,
        string $declineUrl,
        string $chatUrl
    ): void {
        $email = $this->recipientEmail($application);
        $local = $interviewAt->timezone('America/Los_Angeles');
        $zoom = trim((string) $application->zoom_link);
        $zoomLine = $zoom !== ''
            ? '<strong>Zoom:</strong> <a href="' . e($zoom) . '">' . e($zoom) . '</a><br>'
            : '';

        $this->mail->send(
            $email,
            $this->mailName($application),
            'Interview Invitation | To-App Agent Opportunities',
            $this->wrap($this->mailFirstName($application), '
                <p>Following our initial review of your application, we are pleased to invite you to a virtual interview with the To-App Recruitment Team.</p>
                <p>During the interview, we will discuss your professional background, introduce the To-App platform, and explore the opportunity to join our agent network.</p>
                <p><strong>Interview Details</strong></p>
                <p style="margin:16px 0;padding:14px 16px;border-radius:12px;background:#f5faff;border:1px solid #bfdbfe;">
                    <strong>Date:</strong> ' . e($local->format('l, F j, Y')) . '<br>
                    <strong>Time:</strong> ' . e($local->format('g:i A')) . '<br>
                    <strong>Time Zone:</strong> Pacific Time (Los Angeles)<br>
                    ' . $zoomLine . '
                    <strong>Location:</strong> Your personal application page<br>
                    <strong>Your application:</strong> <a href="' . e($chatUrl) . '">' . e($chatUrl) . '</a>
                </p>
                <p>Open that link to join the interview chat. It is unique to your application. There is no login.</p>
                <p>Please confirm whether you are available to attend the scheduled interview by selecting one of the options provided.</p>
                <p style="margin:24px 0;">
                    <a href="' . e($confirmUrl) . '" style="display:inline-block;padding:12px 18px;border-radius:12px;background:#1268f3;color:#fff;text-decoration:none;font-weight:700;margin-right:8px;">Confirm Interview</a>
                    <a href="' . e($declineUrl) . '" style="display:inline-block;padding:12px 18px;border-radius:12px;background:#fff;color:#b91c1c;border:1.5px solid #fecaca;text-decoration:none;font-weight:700;">Decline Interview</a>
                </p>
                <p>We look forward to meeting you.</p>
            ')
        );
    }

    public function interviewConfirmed(AgentApplication $application): void
    {
        $email = $this->recipientEmail($application);
        $interviewAt = $application->interview_at;
        $local = $interviewAt?->timezone('America/Los_Angeles');
        $chatUrl = agentSiteUrl('application/view/' . $application->view_token);
        $zoom = trim((string) $application->zoom_link);
        $zoomLine = $zoom !== ''
            ? '<strong>Zoom:</strong> <a href="' . e($zoom) . '">' . e($zoom) . '</a><br>'
            : '';

        $details = $local
            ? '<p style="margin:16px 0;padding:14px 16px;border-radius:12px;background:#ecfdf5;border:1px solid #a7f3d0;">
                    <strong>Date:</strong> ' . e($local->format('l, F j, Y')) . '<br>
                    <strong>Time:</strong> ' . e($local->format('g:i A')) . '<br>
                    <strong>Time Zone:</strong> Pacific Time (Los Angeles)<br>
                    ' . $zoomLine . '
                    <strong>Location:</strong> Your personal application page
               </p>'
            : '';

        $chatBtn = '<p><a href="' . e($chatUrl) . '" style="display:inline-block;padding:12px 18px;border-radius:12px;background:#1268f3;color:#fff;text-decoration:none;font-weight:700;">Open your application</a></p>';

        $this->mail->send(
            $email,
            $this->mailName($application),
            'Interview Confirmed | To-App Agent Opportunities',
            $this->wrap($this->mailFirstName($application), '
                <p>Your interview with the To-App Recruitment Team has been successfully confirmed.</p>
                <p><strong>Confirmed Interview Details</strong></p>
                ' . $details . $chatBtn . '
                <p>Open your personal application link five minutes before the scheduled time. That page is your interview chat. There is no separate login.</p>
                <p>We look forward to meeting you and discussing your future opportunities with To-App.</p>
            ')
        );
    }

    public function interviewDeclined(AgentApplication $application): void
    {
        $email = $this->recipientEmail($application);
        $this->mail->send(
            $email,
            $this->mailName($application),
            'Interview Rescheduling | To-App Agent Opportunities',
            $this->wrap($this->mailFirstName($application), '
                <p>Thank you for your response.</p>
                <p>We understand that you are unable to attend the scheduled interview.</p>
                <p>Our recruitment team will arrange an alternative interview date and time. You will receive a new interview invitation once the updated schedule has been confirmed by our team.</p>
                <p>No further action is required from you at this time.</p>
                <p>We appreciate your interest in joining To-App and look forward to connecting with you soon.</p>
            ')
        );
    }

    public function agentAccepted(
        AgentApplication $application,
        string $username,
        string $temporaryPassword,
        string $loginUrl,
        string $primaryStateLabel
    ): void {
        $email = $this->recipientEmail($application);
        $this->mail->send(
            $email,
            $this->mailName($application),
            'Congratulations! Welcome to the To-App Agent Network',
            $this->wrap($this->mailFirstName($application), '
                <p><strong>Congratulations!</strong></p>
                <p>We are pleased to inform you that you have successfully passed your interview and have been accepted to join the To-App Agent Network.</p>
                <p>We are excited to welcome you to our growing community of insurance professionals.</p>
                <p>Your To-App Agent account has been successfully created. Please use the initial login credentials provided below to access your account.</p>
                <p><strong>Your Agent Account Details</strong></p>
                <p style="margin:16px 0;padding:14px 16px;border-radius:12px;background:#f5faff;border:1px solid #bfdbfe;">
                    <strong>Agent Name:</strong> ' . e($this->mailName($application)) . '<br>
                    <strong>Primary Licensed State:</strong> ' . e($primaryStateLabel) . '<br>
                    <strong>Username:</strong> ' . e($username) . '<br>
                    <strong>Temporary Password:</strong> ' . e($temporaryPassword) . '
                </p>
                <p><a href="' . e($loginUrl) . '" style="display:inline-block;padding:12px 18px;border-radius:12px;background:#1268f3;color:#fff;text-decoration:none;font-weight:700;">Log In to Agent Portal</a></p>
                <p>For your security, you will be required to create a new password upon your first login.</p>
                <p>Please complete any applicable onboarding, contracting, appointment, and compliance requirements before beginning insurance-related activities.</p>
                <p>We are delighted to have you on board and look forward to building a successful future together.</p>
                <p><strong>Welcome to To-App!</strong></p>
            ')
        );
    }

    public function passwordReset(string $toEmail, string $fullName, string $username, string $temporaryPassword, string $loginUrl): void
    {
        $cleanName = $this->withoutNotApplicable($fullName);
        $first = explode(' ', $cleanName)[0] ?: 'Agent';
        $this->mail->send(
            $toEmail,
            $cleanName,
            'Password Reset | To-App Agent Portal',
            $this->wrap($first, '
                <p>Your To-App Agent password has been reset by our team.</p>
                <p style="margin:16px 0;padding:14px 16px;border-radius:12px;background:#f5faff;border:1px solid #bfdbfe;">
                    <strong>Username:</strong> ' . e($username) . '<br>
                    <strong>Temporary Password:</strong> ' . e($temporaryPassword) . '
                </p>
                <p><a href="' . e($loginUrl) . '" style="display:inline-block;padding:12px 18px;border-radius:12px;background:#1268f3;color:#fff;text-decoration:none;font-weight:700;">Log In to Agent Portal</a></p>
                <p>For your security, you will be required to create a new password after signing in.</p>
            ')
        );
    }

    protected function recipientEmail(AgentApplication $application): string
    {
        $application->loadMissing('applicant');
        $email = strtolower(trim((string) $application->applicant?->email));
        if ($email === '' || str_ends_with($email, '@agents.pending')) {
            throw new \RuntimeException('Applicant email is missing.');
        }

        return $email;
    }

    protected function mailName(AgentApplication $application): string
    {
        return $this->withoutNotApplicable(implode(' ', [
            $application->first_name,
            $application->middle_name,
            $application->last_name,
        ]));
    }

    protected function mailFirstName(AgentApplication $application): string
    {
        $first = $this->withoutNotApplicable((string) $application->first_name);
        if ($first !== '') {
            return explode(' ', $first)[0];
        }

        $name = $this->mailName($application);

        return $name !== '' ? explode(' ', $name)[0] : 'Applicant';
    }

    protected function withoutNotApplicable(string $value): string
    {
        $parts = preg_split('/\s+/', trim($value)) ?: [];
        $kept = array_values(array_filter($parts, fn ($part) => $part !== '' && strcasecmp($part, 'N/A') !== 0 && strcasecmp($part, 'NA') !== 0));

        return implode(' ', $kept);
    }

    protected function wrap(string $firstName, string $bodyHtml): string
    {
        $name = trim($firstName) !== '' ? e($firstName) : 'Applicant';

        return '<p>Dear ' . $name . ',</p>'
            . $bodyHtml
            . '<p>Best regards,<br>To-App Recruitment Team<br>Tonkow Tek LLP</p>';
    }
}
