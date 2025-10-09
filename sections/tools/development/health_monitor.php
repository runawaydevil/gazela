<?php
/** @phpstan-var \Gazelle\User $Viewer */
/** @phpstan-var \Twig\Environment $Twig */

declare(strict_types=1);

namespace Gazelle;

if (!$Viewer->permitted('admin_manage_permissions')) {
    Error403::error('You do not have permission to access health monitoring.');
}

echo $Twig->render('admin/health-monitor.twig', [
    'viewer' => $Viewer,
]);