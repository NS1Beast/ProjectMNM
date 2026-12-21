<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Services\PlacementService;

final class PlacementController
{
    public function show(Request $request, array $params): void
    {
        Auth::requireAuth();
        $service = new PlacementService();
        Response::view('learn/placement', [
            'pageTitle' => 'Kiểm tra trình độ đầu vào (Placement Test)',
            'currentPath' => '/placement',
            'questions' => $service->questions(),
            'result' => null,
        ], 'fullscreen');
    }

    public function submit(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $answers = $request->input('answers', []);
        if (!is_array($answers)) {
            $answers = [];
        }
        $service = new PlacementService();
        $result = $service->evaluate($user['id'], $answers);

        Response::view('learn/placement', [
            'pageTitle' => 'Kết quả Placement Test',
            'currentPath' => '/placement',
            'questions' => $service->questions(),
            'result' => $result,
        ], 'fullscreen');
    }
}
