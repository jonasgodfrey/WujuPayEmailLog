<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Webklex\IMAP\Facades\Client;
use App\Models\IncomingEmail;
use Illuminate\Support\Facades\Storage;
class IncomingMailCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:incoming-mail-command';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
        public function handle()
    {
        $this->info('Connecting to IMAP server...');
        $client = Client::account('default');
        $client->connect();

        $inbox = $client->getFolder('INBOX');

        $messages = $inbox->messages()->unseen()->get();

        $this->info('Found ' . $messages->count() . ' new messages.');

        foreach ($messages as $message) {

            $attachmentsData = [];
            foreach ($message->getAttachments() as $attachment) {
                $filename = $attachment->getName();
                $path = 'emails/' . now()->format('Y-m-d') . '/' . $filename;

                $contents = $attachment->getContents();

                if ($contents === null) {
                    continue;
                }

                Storage::put($path, $contents);

                $attachmentsData[] = [
                    'path' => $path,
                    'name' => $filename,
                    'size' => $attachment->getSize(),
                    'mime' => $attachment->getMime()
                ];
            }

            $from = $message->getFrom()[0]->mail ?? 'unknown';

            $to = collect($message->getTo())
                ->map(fn($r) => $r->mail ?? '')
                ->filter()
                ->implode(',');

            IncomingEmail::create([
                'from'        => $from,
                'to'          => $to,
                'subject'     => $message->getSubject() ?? '',
                'body'        => $message->getTextBody() ?? $message->getHTMLBody(),
                'attachments' => $attachmentsData,
            ]);


            // Mark message as seen
            $message->setFlag(['Seen']);
        }

        $this->info('Emails saved successfully!');
    }
}
