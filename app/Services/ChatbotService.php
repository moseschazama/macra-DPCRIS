<?php

namespace App\Services;

use App\Models\AiAction;
use App\Models\Parcel;
use App\Support\ParcelEventLabel;
use Illuminate\Support\Str;

class ChatbotService
{
    public const RULE_VERSION = 'CHAT-2026.1';

    /**
     * Grounded, rule-based tracking assistant. Only answers from parcel records; never invents facts.
     *
     * @return array{intent: string, reply: string, escalate: bool, verified: bool}
     */
    public function respond(Parcel $parcel, string $message, bool $verified): array
    {
        $text = Str::lower(trim($message));
        $chichewa = $this->isChichewa($text);
        $intent = $this->detectIntent($text);
        $reply = $this->compose($intent, $parcel, $verified, $chichewa);
        $escalate = in_array($intent, ['lost', 'damage', 'human', 'complaint'], true);

        AiAction::query()->create([
            'action_type' => 'chatbot',
            'actor' => 'automation',
            'entity_type' => Parcel::class,
            'entity_id' => (string) $parcel->id,
            'rule_version' => self::RULE_VERSION,
            'inputs_hash' => hash('sha256', $text),
            'output' => ['intent' => $intent, 'verified' => $verified, 'escalate' => $escalate, 'reply' => $reply],
            'explanation' => [
                'intent' => $intent,
                'language' => $chichewa ? 'ny' : 'en',
                'sources' => ['parcel.status', 'parcel.last_event', 'parcel.commitment_due_at'],
                'no_invented_facts' => true,
            ],
            'human_decision' => 'not_required',
            'created_at' => now(),
        ]);

        return ['intent' => $intent, 'reply' => $reply, 'escalate' => $escalate, 'verified' => $verified];
    }

    public function detectIntent(string $text): string
    {
        if (preg_match('/\b(hello|hi|hey|moni|muli bwanji|good (morning|afternoon|evening))\b/u', $text)) {
            return 'greeting';
        }
        if (preg_match('/\b(human|agent|person|call me|speak to|talk to|officer|manager|thandizo)\b/u', $text)) {
            return 'human';
        }
        if (preg_match('/\b(lost|missing|not arrived|never arrived|stolen|not received|sowa|latayika|sanafike)\b/u', $text)) {
            return 'lost';
        }
        if (preg_match('/\b(damage|damaged|broken|crushed|spoilt|wonongeka)\b/u', $text)) {
            return 'damage';
        }
        if (preg_match('/\b(fee|fees|price|cost|tariff|charge|how much|ndalama|mtengo)\b/u', $text)) {
            return 'fee';
        }
        if (preg_match('/\b(collect|collection|pick ?up|where do i|where can i|which office|which branch|mutenge|kutenga)\b/u', $text)) {
            return 'collection';
        }
        if (preg_match('/\b(complain|complaint|report|dandaulo|madandaulo)\b/u', $text)) {
            return 'complaint';
        }
        if (preg_match('/\b(when|arrive|eta|delay|delayed|late|how long|liti|tadikira|why.*late)\b/u', $text)) {
            return 'eta';
        }
        if (preg_match('/\b(track|status|where is|locate|parcel|package|katundu|update|zotsatira)\b/u', $text)) {
            return 'status';
        }

        return 'fallback';
    }

    private function isChichewa(string $text): bool
    {
        return (bool) preg_match('/\b(moni|muli bwanji|katundu|zotsatira|liti|tadikira|ndalama|mtengo|sowa|latayika|wonongeka|mutenge|kutenga|thandizo|dandaulo|sanafike)\b/u', $text);
    }

    private function compose(string $intent, Parcel $parcel, bool $verified, bool $chichewa): string
    {
        $parcel->loadMissing(['destinationDistrict', 'originDistrict', 'lastEvent', 'serviceStandard']);
        $tracking = $parcel->tracking_no;
        $status = $parcel->statusEnum()->label();
        $destination = $parcel->destinationDistrict?->name ?? 'destination';
        $last = $parcel->lastEvent;
        $lastLine = $last !== null ? sprintf('%s on %s%s', ParcelEventLabel::for($last->type), $last->occurred_at->format('d M Y H:i'), $last->notes ? ' — '.$last->notes : '') : 'no events recorded';
        $dueLine = $parcel->commitment_due_at !== null ? $parcel->commitment_due_at->format('d M Y H:i') : null;

        $en = match ($intent) {
            'greeting' => "Hello. I can help with updates for parcel {$tracking}. Ask about status, expected arrival, fees, collection or report a problem.",
            'status' => "Parcel {$tracking} is currently: {$status}. Latest event: {$lastLine}.",
            'eta' => $parcel->isTerminal()
                ? "Parcel {$tracking} is closed ({$status}).".($parcel->delivered_at ? ' Delivered on '.$parcel->delivered_at->format('d M Y H:i').'.' : '')
                : "Parcel {$tracking} is {$status}. ".($dueLine ? "The operator's committed delivery deadline is {$dueLine}." : 'No delivery deadline has been set for this service.').' '.($parcel->service_state === 'delayed' ? 'This parcel is past its committed window; a compliance alert has been raised.' : ''),
            'fee' => $verified
                ? 'Charges for parcel '.$tracking.': applied MWK '.number_format((float) $parcel->applied_tariff_mwk, 2).($parcel->expected_tariff_mwk !== null ? '; approved tariff MWK '.number_format((float) $parcel->expected_tariff_mwk, 2).($parcel->tariff_mismatch ? ' (difference flagged for review).' : '.') : ' (no approved tariff band found to compare).')
                : 'For charge details on parcel '.$tracking.", verify your identity with the one-time code sent to the recipient's phone. The service type is {$parcel->service_type}.",
            'collection' => $last !== null && $last->type === 'arrived'
                ? "Parcel {$tracking} has arrived at {$destination}. Bring your ID and the tracking number to the {$destination} office shown on your collection notice."
                : "Parcel {$tracking} has not yet been marked as arrived at {$destination} (current status: {$status}). You will be notified when it is ready for collection if you consented to updates.",
            'lost' => "If parcel {$tracking} has not arrived and the delivery window has passed, you can lodge a complaint on the Complaints page. Quote the tracking number and the last recorded event: {$lastLine}.",
            'damage' => "You can lodge a damage complaint on the Complaints page and attach a photo as evidence for parcel {$tracking}. Keep the packaging until the complaint is reviewed.",
            'complaint' => "You can submit a complaint on the Complaints page using tracking number {$tracking}. You will receive a reference to follow its status.",
            'human' => "A complaint on parcel {$tracking} will be routed to the operator and MACRA for follow-up. You can also submit it on the Complaints page so it is tracked with a reference.",
            default => "I can only answer questions about this parcel from its recorded data. For parcel {$tracking}, the current status is: {$status}. You can ask about status, arrival time, fees or collection.",
        };

        if ($chichewa) {
            return $en.' [Chichewa: Katundu '.$tracking.' ali ndi mkhalidwe: '.$status.'.]';
        }

        return $en;
    }
}
