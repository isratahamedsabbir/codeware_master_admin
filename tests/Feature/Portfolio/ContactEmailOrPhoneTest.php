<?php

use App\Livewire\Frontend\ContactForm;
use App\Models\Contact;
use Livewire\Livewire;

function fillContactForm(array $props, string $reach)
{
    return Livewire::test(ContactForm::class, $props)
        ->set('full_name', 'Jane Doe')
        ->set('email', $reach)
        ->set('subject', 'Hello')
        ->set('message', 'A message')
        ->call('send');
}

it('stores a phone number left in the email field when the theme allows it', function () {
    fillContactForm(['emailOrPhone' => true], '+880 1712-345678')->assertHasNoErrors();

    expect(Contact::first())->phone_number->toBe('+880 1712-345678')->email->toBe('');
});

it('still stores an email address as an email', function () {
    fillContactForm(['emailOrPhone' => true], 'jane@example.com')->assertHasNoErrors();

    expect(Contact::first())->email->toBe('jane@example.com')->phone_number->toBe('');
});

it('rejects text that is neither', function (string $reach) {
    fillContactForm(['emailOrPhone' => true], $reach)->assertHasErrors('email');
})->with(['hello', 'jane@', '12345', '()()()()']);

it('keeps asking for an email everywhere else', function () {
    fillContactForm([], '01712345678')->assertHasErrors('email');
});
