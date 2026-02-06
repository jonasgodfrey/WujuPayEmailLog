<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Webklex\IMAP\Facades\Client;
use App\Models\IncomingEmail;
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

                $attachmentsData = [];
                foreach ($message->getAttachments() as $attachment) {
                    $filename = $attachment->getName() ?? 'attachment';
                    $dir = 'emails/' . now()->format('Y-m-d');
                    if (!Storage::exists($dir)) {
                        Storage::makeDirectory($dir);
                    }
                    $path = $dir . '/' . $filename;

                    $contents = $attachment->getContents();
                    if ($contents === null) continue; 

                    Storage::put($path, $contents);

                    $attachmentsData[] = [
                        'path' => $path,
                        'name' => $filename,
                        'size' => $attachment->getSize(),
                        'mime' => $attachment->getMime(),
                    ];
                }


                $from = $message->getFrom()[0]->mail ?? 'unknown';
                $to = collect($message->getTo())
                    ->map(fn($r) => is_object($r) && property_exists($r, 'mail') ? $r->mail : '')
                    ->filter()
                    ->implode(',');
                IncomingEmail::create([
                    'message_id'  => $messageId,
                    'from'        => $from,
                    'to'          => $to,
                    'subject'     => $message->getSubject() ?? '',
                    'body'        => $message->getTextBody() ?? $message->getHTMLBody(),
                    'attachments' => $attachmentsData,
                ]);

                $this->info("Saved email from $from with subject: " . $message->getSubject());

                // Optional: mark as seen
                $message->setFlag(['Seen']);

            } catch (\Exception $e) {
                $this->error('Failed to save message: ' . $e->getMessage());
                continue;
            }
        }

        $this->info('Finished pulling new emails.');
    }
}
