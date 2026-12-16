<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

/**
 * Only answers we know are true are published. Policies the hotel still has to
 * decide are added hidden, for an admin to complete. Safe to run again: existing
 * questions are never overwritten.
 */
class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            ['Where is the party?', "At Sky Yard, the rooftop on the 9th floor of Hotel MaRadha, 31 St. Kilda's Lane, Marine Drive, Colombo 03.", true],
            ['What should I wear?', 'The dress code is smart casual.', true],
            ['How do I get my ticket?', 'Once your payment goes through, we send your ticket to your WhatsApp and by email. You can also find it again on this site with your WhatsApp number.', true],
            ['What do I need at the gate?', 'Your ticket, on your phone or printed, and the phone with the WhatsApp number you booked with. We send a short code to that number and you read it out to enter.', true],
            ['Can I book for a group?', 'Yes. One booking can cover several people on one ticket. The limit is shown beside each ticket type.', true],
            ['Can my group arrive at different times?', 'Yes. One ticket can be used until everyone on it has arrived, but the person who booked must be reachable to read out the code each time.', true],
            ['Can I get a refund?', 'To be confirmed by the hotel.', false],
            ['Is there an age limit?', 'To be confirmed by the hotel.', false],
            ['Is there parking?', 'To be confirmed by the hotel.', false],
        ];

        foreach ($faqs as $sort => [$question, $answer, $active]) {
            Faq::firstOrCreate(['question' => $question], ['answer' => $answer, 'is_active' => $active, 'sort' => $sort]);
        }
    }
}
