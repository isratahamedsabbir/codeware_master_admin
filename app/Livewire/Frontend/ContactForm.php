<?php

namespace App\Livewire\Frontend;

use App\Concerns\LimitsSubmissions;
use App\Models\Contact;
use App\Support\Telegram;
use Closure;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Public contact form, embedded on the "contact" page in every theme. Writes
 * straight to the same Contact model the admin's Contacts inbox reads from
 * (Contact::booted() already notifies admins on create) — no separate API
 * round-trip needed since this renders server-side in the same app.
 *
 * Collects name/email/subject/message. phone_number is a NOT NULL column on
 * Contact but isn't meaningful to collect from this short form, so it is
 * filled with a placeholder default rather than shown as a field.
 */
class ContactForm extends Component
{
    use LimitsSubmissions;

    public string $full_name = '';

    public string $email = '';

    public string $subject = '';

    public string $message = '';

    public bool $sent = false;

    /** Optional message placeholder a theme can pass in (its own wording). */
    public string $messagePlaceholder = '';

    /** A theme may let visitors leave a phone number in the email field instead. */
    #[Locked]
    public bool $emailOrPhone = false;

    protected function rules(): array
    {
        return [
            'full_name' => 'required|string|max:255',
            'email' => $this->emailOrPhone ? ['required', 'string', 'max:255', $this->emailOrPhoneRule()] : 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ];
    }

    public function send(): void
    {
        $validated = $this->validate();

        if (! $this->withinSubmissionLimit('contacts', 5, 30, 'message')) {
            return;
        }

        // The one field holds either; each goes to its own column.
        $isPhone = $this->emailOrPhone && ! str_contains($validated['email'], '@');

        Contact::create([
            ...$validated,
            'email' => $isPhone ? '' : $validated['email'],
            'phone_number' => $isPhone ? $validated['email'] : '',
        ]);

        Telegram::notifyContact($validated['subject'], [
            'Full name' => $validated['full_name'],
            ($isPhone ? 'Phone' : 'Email') => $validated['email'],
            'Message' => $validated['message'],
        ]);

        $this->reset(['full_name', 'email', 'subject', 'message']);
        $this->sent = true;
    }

    private function emailOrPhoneRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $valid = str_contains($value, '@')
                ? filter_var($value, FILTER_VALIDATE_EMAIL) !== false
                : preg_match('/^\+?[\d\s\-()]{7,20}$/', $value) && preg_match_all('/\d/', $value) >= 7;

            if (! $valid) {
                $fail(__('Enter a valid email address or phone number.'));
            }
        };
    }

    public function render()
    {
        return view('livewire.frontend.contact-form');
    }
}
