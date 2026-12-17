<?php

namespace App\MessageHandler;

use App\Controller\Admin\MailerController;
use App\Entity\Order;
use App\Message\InvoicePDFMessage;
use Doctrine\ORM\EntityManagerInterface;
use Http\Discovery\Exception\NotFoundException;
use http\Exception\RuntimeException;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Twig\Environment;

#[AsMessageHandler]
final class InvoicePDFMessageHandler
{

    public function __construct(
        private EntityManagerInterface $entityManager,
        private Environment            $twig,
        private MailerController       $mailer
    )
    {
    }

    public function __invoke(InvoicePDFMessage $message): void
    {
        $order = $this->entityManager
            ->getRepository(Order::class)
            ->findOneBy(['id' => $message->orderID]);

        if (!$order) {
            throw new NotFoundException('Could not find order, please try again');
        }

        $html = $this->twig->render('invoice/invoice.html.twig', ['order' => $order]);

        // create a partitioned file from the html string
        $formData = new FormDataPart([
            'files' => new DataPart($html, 'index.html', 'text/html'),
            'paperWidth' => '8.27',
            'paperHeight' => '11.7',
            'printBackground' => 'true',
        ]);

        $client = HttpClient::create();
        try {
            $response = $client->request(
                'POST',
                'http://localhost:3000/forms/chromium/convert/html', [
                'headers' => $formData->getPreparedHeaders()->toArray(),
                'body' => $formData->bodyToIterable(),
            ]);
            $pdf = $response->getContent();
        } catch (TransportExceptionInterface|HttpExceptionInterface $e) {
            throw new \RuntimeException(
                sprintf('Gotenberg Could not generate invoice for order $s',
                    $message->orderID),
                previous: $e
            );
        }


        $invoiceFilePath = dirname(__DIR__, 2) . '/' . Uuid::v7() . '.pdf';

        if (file_put_contents($invoiceFilePath, $pdf) === false) {
            throw new RuntimeException(
                sprintf('Could not save invoice for order %s', $message->orderID));
        }

        $this->mailer->sendInvoice(
            $message->userEmail,
            $message->orderID,
            $invoiceFilePath
        );


    }
}
