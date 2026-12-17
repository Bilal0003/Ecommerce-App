<?php

namespace App\Controller;

use App\Classe\Cart;
use App\Entity\Adresse;
use App\Entity\Order;
use App\Entity\User;
use App\Entity\UserToken;
use App\Form\PasswordUserType;
use App\Form\UpdateProfileType;
use App\Form\UserAddressType;
use App\Repository\OrderRepository;
use App\Security\OtpCustomCodeGenerator;
use App\Security\OtpCustomProvider;
use Doctrine\ORM\EntityManagerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Email\Generator\CodeGeneratorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

final class AccountController extends AbstractController
{

    private EntityManagerInterface $emi;

    public function __construct(
        private CodeGeneratorInterface $codeGenerator,
        private OtpCustomProvider      $emailProvider,
        EntityManagerInterface         $emi,
        private Environment            $twig,
    )
    {
        $this->emi = $emi;
    }

    #[Route('/account', name: 'app_account')]
    public function index(): Response
    {
        return $this->render('account/index.html.twig');
    }

    #[Route('/account/orders/{order_id}/{pdf}',
        name: 'app_my_orders',
        defaults: ['order_id' => null, 'pdf' => null])]
    public function orders(OrderRepository $orderRepository, $order_id, Request $request): Response
    {

        if (!$order_id) {
            $page = $request->query->get('page', 1);
            $user = $this->getUser();
            $orders = $orderRepository->findBy(['user' => $user], ['createdAt' => 'DESC']);
            $paginatedOrders = $orderRepository->paginateOrder($page, 10, $user);
            return $this->render('account/orders.html.twig', ['paginatedOrders' => $paginatedOrders]);
        } else {
            $order = $orderRepository->findOneBy(['id' => $order_id, 'user' => $this->getUser()]);
            if (!$order) return $this->redirectToRoute('app_my_orders');
            return $this->render('account/order.html.twig', ['order' => $order]);
        }
    }

    #[Route("/invoice/{id}/pdf", name: 'app_account_pdf')]
    public function pdf(Order $order): Response
    {
        $html = $this->twig->render('invoice/invoice.html.twig', ['order' => $order]);

        $formData = new FormDataPart([
            'files' => new DataPart($html, 'index.html', 'text/html')
        ]);
        $client = HttpClient::create();
        $gotenbergResponse = $client->request(
            'POST',
            'http://localhost:3000/forms/chromium/convert/html',
            [
                'headers' => $formData->getPreparedHeaders()->toArray(),
                'body' => $formData->bodyToIterable()
            ]
        );

        return new Response($gotenbergResponse->getContent(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="invoice.pdf"'
        ]);
    }

    #[Route('/account/order_confirmed/order-id={order_id}', name: 'app_success', defaults: ['order_id' => null])]
    public function success(Cart $cart, OrderRepository $orderRepository, $order_id): Response
    {
        $cart->clear();

        $order = $orderRepository->findOneBy([
            'id' => $order_id,
            'user' => $this->getUser(),
        ]);

        if (!$order) {
            return $this->redirectToRoute('app_my_orders');
        }

        // temporary
        //$order->setState(2);
        //$this->emi->flush();

        return $this->render('account/success.html.twig');
    }

    #[Route('/account/reset-password', name: 'app_account_reset_pwd')]
    public function resetPassword(
        Request                     $request,
        UserPasswordHasherInterface $passwordHasher,
        OtpCustomCodeGenerator      $codeGenerator,
        OtpCustomProvider           $emailProvider,
    ): Response
    {
        $isGeneratedPwdMatch = null;
        $helpMsg = null;
        // get the logged user instance
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $session = $request->getSession();
        $codeSentKey = 'password_change.code_sent.' . $user->getUuid();
        $codeSent = $session->get($codeSentKey, false);

        $form = $this->createForm(PasswordUserType::class, $user, [
            'emailProvider' => $emailProvider
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {

            if ($form->get('Generate')->isClicked() && $form->isValid()) {
                // generate an authCode, 
                $codeGenerator->generateAndSend($user);
                $session->set($codeSentKey, true);
                $codeSent = true;
                // add help message saying check email for code
                $helpMsg = "Check your email for verification code.";
                return $this->render('account/password.html.twig', [
                    'passwordForm' => $form,
                    'isGeneratedPwdMatch' => false,
                    'user' => $user,
                    'helpMsg' => $helpMsg,
                    'codeSent' => $codeSent
                ]);
            }

            if ($form->get('Validate')->isClicked() && $form->isValid()) {
                // enable the save button once code is validated
                $isGeneratedPwdMatch = true;
                $helpMsg = 'Code matches';

                return $this->render('account/password.html.twig', [
                    'passwordForm' => $form,
                    'isGeneratedPwdMatch' => $isGeneratedPwdMatch,
                    'user' => $user,
                    'helpMsg' => $helpMsg,
                    'codeSent' => $codeSent]);
            }

            if ($form->get('Save')->isClicked() && $form->isValid()) {
                $newPwd = $form->get('newPassword')->getData();
                $hashedNewPwd = $passwordHasher->hashPassword($user, $newPwd);

                $user->setPassword($hashedNewPwd);
                $this->emi->getRepository(UserToken::class)
                    ->findOneBy(
                        [
                            'user' => $user,
                            'type' => '2fa_email'
                        ], ['id' => 'desc'])?->setUsedAt(new \DateTimeImmutable('now'));

                $this->emi->flush();


                $session->remove($codeSentKey);

                $this->addFlash(
                    'success',
                    'Password updated successfully.'
                );
                return $this->redirectToRoute('app_account');
            }

        }

        return $this->render('account/password.html.twig', [
            'passwordForm' => $form->createView(),
            'isGeneratedPwdMatch' => $isGeneratedPwdMatch,
            'user' => $user,
            'helpMsg' => $helpMsg,
            'codeSent' => $codeSent
        ]);
    }

    #[Route('/account/addresses', name: 'app_account_addresses')]
    public function addresses(): Response
    {
        return $this->render('account/addresses.html.twig');
    }

    #[Route('/account/addresses/add', name: 'app_create_addresse')]
    public function createAddresse(
        Request $request,
    ): Response
    {
        $adresse = new Adresse();
        $user = $this->getUser();
        $adresse->setUser($user);
        $form = $this->createForm(UserAddressType::class, $adresse);
        //dd($this->generateUrl('app_order', [], UrlGeneratorInterface::ABSOLUTE_URL));
        $form->handleRequest($request);
        $queryParam_from = $request->query->get('from');

        if ($form->isSubmitted() && $form->isValid()) {
            $this->emi->persist($adresse);
            $this->emi->flush();

            $this->addFlash('success', 'Addresse saved.');

            if ($queryParam_from === 'order') {
                return $this->redirectToRoute('app_order');
            } else {
                return $this->redirectToRoute('app_account_addresses');
            }
        }

        return $this->render('account/addressForm.html.twig', [
            'addressFrom' => $form->createView()
        ]);

    }

    #[Route("/account/profile", name: 'app_edit_profile')]
    public function profileOverview(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $initialProfile = [
            'firstname' => (string)$user->getFirstname(),
            'lastname' => (string)$user->getLastname(),
            'email' => (string)$user->getEmail(),
        ];

        $form = $this->createForm(UpdateProfileType::class, $user);
        $form->handleRequest($request);
        if ($form->isSubmitted()) {
            $updatedProfile = [
                'firstname' => (string)$user->getFirstname(),
                'lastname' => (string)$user->getLastname(),
                'email' => (string)$form->get('email')->getData(),
            ];
            $isEmailEdited = $initialProfile['email'] != $updatedProfile['email'];
            $authCode = $form->get('authCode')->getData();

            // When Save button clicked on initially rendered form
            if ($form->get('Update')->isClicked() && !$authCode && $form->isValid()) {
                if (!$isEmailEdited) {
                    $this->emi->flush();
                    $this->addFlash('success', 'Changes saved.');
                    return $this->redirectToRoute('app_edit_profile');
                } else {
                    $this->addFlash('info', 'An additional step is required for updating email');
                    // send a otp to email
                    $this->codeGenerator->generateAndSend($user);
                    $helpMsg = 'Enter the code sent to your email.';
                    return $this->render('account/profile.html.twig', [
                        'updateProfileForm' => $form,
                        'initialProfile' => $initialProfile,
                        'isEmailEdited' => true,
                        'helpMsg' => $helpMsg
                    ]);
                }
            }
            // When save button clicked after authCode field is rendered
            if ($form->get('Update')->isClicked() && $authCode && $form->isValid()) {

                $user->setEmail($updatedProfile['email']);
                // set token used
                $this->emi->getRepository(UserToken::class)->findOneBy(
                    ['token_hash' => hash('sha256', $authCode)])
                    ->setUsedAt(new \DateTimeImmutable('now'));

                $this->emi->flush();
                $this->addFlash('success', 'Changes saved.');
                return $this->redirectToRoute('app_edit_profile');
            } // this condition is reached when the authCode is invalid
            else {
                $this->emi->getRepository(UserToken::class)
                    ->findOneBy(
                        [
                            'user' => $user,
                            'type' => '2fa_email'
                        ], ['id' => 'desc'])?->decrementAttempts();
                $this->emi->flush();

                return $this->render('account/profile.html.twig', [
                    'updateProfileForm' => $form,
                    'initialProfile' => $initialProfile,
                    'isEmailEdited' => true,]);

            }


        }

        return $this->render('account/profile.html.twig', [
            'updateProfileForm' => $form->createView(),
            'initialProfile' => $initialProfile,
            'isEmailEdited' => false
        ]);
    }

}
