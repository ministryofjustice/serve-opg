<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Common\BruteForceChecker;
use App\Security\LoginFormAuthenticator;
use App\Service\Security\LoginAttempts\AttemptsStorageInterface;
use App\Service\Security\LoginAttempts\Exception\BruteForceAttackDetectedException;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

class LoginFormAuthenticatorTest extends TestCase
{
    private EntityManagerInterface&Stub $entityManager;
    private CsrfTokenManagerInterface&Stub $csrfTokenManager;
    private AttemptsStorageInterface $storage;

    public function setUp(): void
    {
        $this->entityManager = $this->createStub(EntityManagerInterface::class);
        $this->csrfTokenManager = $this->createStub(CsrfTokenManagerInterface::class);
        $this->storage = $this->createMock(AttemptsStorageInterface::class);
    }

    public function testAuthenticateBruteForceLockReached(): void
    {
        $email = 'testauthenticateuserbad@foo.bar';

        $attemptsSoFar = [1];

        $bruteForceChecker = $this->createMock(BruteForceChecker::class);

        $sut = new LoginFormAuthenticator(
            $this->entityManager,
            $this->createStub(UrlGeneratorInterface::class),
            $this->csrfTokenManager,
            $bruteForceChecker,
            $this->storage,
            [[5, 100, 200]]
        );

        $session = self::createMock(SessionInterface::class);
        $session->expects(self::once())
            ->method('set')
            ->with(SecurityRequestAttributes::LAST_USERNAME, $email);

        $request = self::createMock(Request::class);
        $request->expects($this->once())
            ->method('getSession')
            ->willReturn($session);

        $request->request = new InputBag();
        $request->request->add(['email' => $email, 'password' => '', '_csrf_token' => '']);

        $this->storage->expects(self::once())
            ->method('getAttempts')
            ->with($email)
            ->willReturn($attemptsSoFar);

        $bruteForceChecker->expects(self::once())
            ->method('hasToWait')
            ->with(
                $attemptsSoFar,
                5,
                100,
                200,
                self::isInt()
            )
            ->willReturn(200);

        self::expectException(BruteForceAttackDetectedException::class);

        $sut->authenticate($request);
    }

    public function testAuthenticateBruteForceLockNotReached(): void
    {
        $email = 'testauthenticateuser@foo.bar';
        $attemptsSoFar = [1];

        $bruteForceChecker = $this->createMock(BruteForceChecker::class);

        $sut = new LoginFormAuthenticator(
            $this->entityManager,
            $this->createStub(UrlGeneratorInterface::class),
            $this->csrfTokenManager,
            $bruteForceChecker,
            $this->storage,
            [[5, 100, 200]]
        );

        $session = self::createMock(SessionInterface::class);
        $session->expects(self::once())
            ->method('set')
            ->with(SecurityRequestAttributes::LAST_USERNAME, $email);

        $request = self::createMock(Request::class);
        $request->expects($this->once())
            ->method('getSession')
            ->willReturn($session);

        $request->request = new InputBag();
        $request->request->add(['email' => $email, 'password' => '', '_csrf_token' => '']);

        $this->storage->expects(self::once())
            ->method('getAttempts')
            ->with($email)
            ->willReturn($attemptsSoFar);

        $bruteForceChecker->expects(self::once())
            ->method('hasToWait')
            ->with(
                $attemptsSoFar,
                5,
                100,
                200,
                self::isInt()
            )
            ->willReturn(false);

        $result = $sut->authenticate($request);
    }

    public function testOnAuthenticationSuccessNonNullUser(): void
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);

        $sut = new LoginFormAuthenticator(
            $this->entityManager,
            $urlGenerator,
            $this->csrfTokenManager,
            $this->createStub(BruteForceChecker::class),
            $this->storage,
            [[5, 100, 200]]
        );

        $userIdentifier = 'foomo.barmo@foo.bar';

        $request = self::createMock(Request::class);
        $session = self::createMock(SessionInterface::class);
        $token = self::createMock(TokenInterface::class);
        $user = self::createMock(UserInterface::class);

        $this->storage->expects(self::once())->method('resetAttempts')->with($userIdentifier);
        $urlGenerator->expects(self::once())->method('generate')->with('homepage')->willReturn('/');
        $request->expects(self::once())->method('getSession')->willReturn($session);
        $session->expects(self::once())->method('get')->with(self::anything())->willReturn(null);
        $user->expects($this->once())->method('getUserIdentifier')->willReturn($userIdentifier);
        $token->expects(self::once())->method('getUser')->willReturn($user);

        $response = $sut->onAuthenticationSuccess($request, $token, 'main');

        self::assertEquals('/', $response->getTargetUrl());
    }

    public function testOnAuthenticationFailureStoresAttempt(): void
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);

        $sut = new LoginFormAuthenticator(
            $this->entityManager,
            $urlGenerator,
            $this->csrfTokenManager,
            $this->createStub(BruteForceChecker::class),
            $this->storage,
            [[5, 100, 200]]
        );

        $email = 'moo.bar@foo.bar';

        $request = self::createMock(Request::class);
        $session = self::createMock(SessionInterface::class);
        $exception = new BruteForceAttackDetectedException();

        $request->expects(self::once())->method('getSession')->willReturn($session);
        $session->expects(self::once())->method('get')->with(SecurityRequestAttributes::LAST_USERNAME)->willReturn($email);
        $session->expects(self::once())->method('set')->with(SecurityRequestAttributes::AUTHENTICATION_ERROR, $exception);

        $this->storage->expects(self::once())->method('storeAttempt')->with($email, self::isInt());
        $urlGenerator->expects(self::once())->method('generate')->with('app_login')->willReturn('/login');

        $response = $sut->onAuthenticationFailure($request, $exception);

        self::assertEquals('/login', $response->getTargetUrl());
    }
}
