<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Services\SuggestService;

/** Saran untuk dropdown kolom pencarian (hanya baca). Riwayat Aktivitas (audit) hanya untuk Super Admin, sama seperti halamannya. */
final class SuggestController extends Controller
{
    public function search(): Response
    {
        $this->releaseSession();
        $scope = $this->req->str('scope');
        if (!in_array($scope, SuggestService::scopes(), true)) {
            return $this->fail('Lingkup tidak dikenal.', 422);
        }
        if ($scope === 'audit' && ($this->user()['role'] ?? '') !== 'super_admin') {
            return $this->fail('Tidak diizinkan.', 403);
        }
        return $this->ok(['items' => SuggestService::lookup($scope, $this->req->str('q'))]);
    }
}
