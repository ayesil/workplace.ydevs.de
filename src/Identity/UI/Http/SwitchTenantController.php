<?php

declare(strict_types=1);

namespace App\Identity\UI\Http;

use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Session\SwitchTenant;
use App\Identity\Infrastructure\Security\AuthenticatedMember;
use App\Identity\UI\Http\Request\SwitchTenantRequest;
use App\Identity\UI\Http\Security\LoginAuthenticator;
use App\Shared\Domain\Tenancy\TenantId;
use OpenApi\Attributes as OA;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Routing\Attribute\Route;

final readonly class SwitchTenantController
{
    public function __construct(
        private CurrentSession $currentSession,
        private SwitchTenant $switchTenant,
        private Security $security,
    ) {
    }

    #[Route('/api/v1/me/active-membership', name: 'api_me_active_membership', defaults: ['_tenant_context' => false], methods: ['POST'])]
    #[OA\Post(summary: 'Switch to another tenant of the own account', tags: ['Me'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['tenantId'], properties: [new OA\Property(property: 'tenantId', type: 'string', format: 'uuid')]))]
    #[OA\Response(response: 200, description: 'Switched. The session ID is new and CSRF tokens are rotated; clear every client cache.', content: new OA\JsonContent(required: ['status'], properties: [new OA\Property(property: 'status', type: 'string', enum: ['authenticated', 'mfa_enrolment_required'])]))]
    #[OA\Response(response: 404, description: 'No active membership in that tenant.')]
    public function __invoke(Request $request, #[MapRequestPayload] SwitchTenantRequest $payload): JsonResponse
    {
        $current = $this->currentSession->principal() ?? throw new UnauthorizedHttpException('Session');
        $next = ($this->switchTenant)($current, TenantId::fromString($payload->tenantId));
        if ($next !== $current) {
            $this->security->login(AuthenticatedMember::fromPrincipal($next), LoginAuthenticator::class);
            $request->getSession()->migrate(true);
        }

        return new JsonResponse(['status' => $next->mfaEnrolmentRequired ? 'mfa_enrolment_required' : 'authenticated'], headers: ['Cache-Control' => 'no-store']);
    }
}
