<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Support\Popup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The email-signup popup's form. Answers with the popup's coupon code, if it has one. */
class PopupSubscribeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(Popup::value('popup_type') === 'newsletter' && Popup::status()['state'] === 'live', 404);

        $email = $request->validate(['email' => 'required|email|max:255'])['email'];

        $subscriber = Subscriber::firstOrNew(['email' => $email]);
        $already = $subscriber->exists && $subscriber->status === 'subscribed';

        if (! $already) {
            $subscriber->status = 'subscribed';
            $subscriber->save();
        }

        return response()->json([
            'message' => $already ? __('You\'re already subscribed!') : __('Thanks for subscribing!'),
            'code' => Popup::coupon()?->code,
        ]);
    }
}
