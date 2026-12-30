<?php

namespace App\Services\Export;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ContactCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return Contact::query()
            ->whereIn('id', $this->ids($filters))
            ->latest()
            ->orderByDesc('id');
    }

    public function headers(): array
    {
        return ['ID', 'Name', 'Email', 'Phone', 'Subject', 'Message', 'Status', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var Contact $contact */
        $contact = $record;

        return [
            $contact->id,
            $contact->full_name,
            $contact->email,
            $contact->phone_number,
            $contact->subject,
            $contact->message,
            $contact->status,
            $contact->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'contacts';
    }
}
