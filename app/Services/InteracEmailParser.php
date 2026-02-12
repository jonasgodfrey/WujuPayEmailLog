<?php

namespace App\Services;

class InteracEmailParser
{
    public function parse(string $html): array
    {
        $text = html_entity_decode(strip_tags($html));

        $data = [];
        preg_match('/Date:\s*(.+)/i', $text, $dateMatch);
        $data['transfer_date'] = $dateMatch[1] ?? null;
        preg_match('/Reference Number:\s*(.+)/i', $text, $refMatch);
        $data['reference_number'] = $refMatch[1] ?? null;
        preg_match('/\$\d+\.\d{2}\s*\(CAD\)/', $text, $amountMatch);
        $data['amount'] = $amountMatch[0] ?? null;
        preg_match('/Message:\s*(.+)/i', $text, $messageMatch);
        $data['transfer_message'] = $messageMatch[1] ?? null;
        preg_match('/Sent From:\s*(.+)/i', $text, $senderMatch);
        $data['sender_name'] = $senderMatch[1] ?? null;

        return $data;
    }
}
