<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Webklex\IMAP\Facades\Client;
use App\Models\IncomingEmail;
use App\Services\InteracEmailParser;
use Illuminate\Support\Facades\Storage;

class PullNewEmails extends Command
{
    protected $signature = 'emails:pull-new';
    protected $description = 'Pull new incoming emails and save them to the database';

    public function handle()
    {
        $this->info('Connecting to IMAP server...');

        $client = Client::account('default');
        $client->connect();

        $inbox = $client->getFolder('INBOX');
        $messages = $inbox->messages()->unseen()->get();

        $this->info('Found ' . $messages->count() . ' new messages.');

        foreach ($messages as $message) {
            try {

                $messageId = $message->getMessageId();

                if (IncomingEmail::where('message_id', $messageId)->exists()) {
                    continue;
                }

                $body = $message->getHTMLBody() ?? $message->getTextBody() ?? '';
                $attachmentsData = [];
                foreach ($message->getAttachments() as $attachment) {
                    $filename = $attachment->getName() ?? 'attachment';
                    $dir = 'emails/' . now()->format('Y-m-d');

                    if (!Storage::exists($dir)) {
                        Storage::makeDirectory($dir);
                    }

                    $path = $dir . '/' . $filename;

                    if ($attachment->getContents()) {
                        Storage::put($path, $attachment->getContents());
                    }

                    $attachmentsData[] = [
                        'path' => $path,
                        'name' => $filename,
                        'size' => $attachment->getSize(),
                        'mime' => $attachment->getMime(),
                    ];
                }

                $from = $message->getFrom()[0] ?? null;
                $replyTo = $message->getReplyTo()[0] ?? null;
                $to = $message->getTo()[0] ?? null;

                $parser = new InteracEmailParser();
                $interacData = $parser->parse($body);

                IncomingEmail::create([
                    'message_id'       => $messageId,
                    'from_email'       => $from?->mail,
                    'from_name'        => $from?->personal,
                    'to_email'         => $to?->mail,
                    'reply_to_email'   => $replyTo?->mail,
                    'subject'          => $message->getSubject(),
                    'body'             => $body,
                    'attachments'      => $attachmentsData,
                    'reference_number' => $interacData['reference_number'] ?? null,
                    'transfer_date'    => $interacData['transfer_date'] ?? null,
                    'amount'           => $interacData['amount'] ?? null,
                    'transfer_message' => $interacData['transfer_message'] ?? null,
                    'sender_name'      => $interacData['sender_name'] ?? null,
                    'metadata'         => $interacData,
                ]);

                $message->setFlag(['Seen']);

                $this->info("Saved email: " . $message->getSubject());

            } catch (\Exception $e) {
                $this->error('Failed to save message: ' . $e->getMessage());
                continue;
            }
        }

        $this->info('Finished pulling new emails.');
    }
}
