<?php

declare(strict_types=1);

namespace app\controllers;

use Flight;
use DateTimeImmutable;

abstract class BaseController
{
    private const PAGE_SIZE = 20;

    protected function paginationData(int $totalItems): array
    {
        $totalPages = max(1, (int) ceil($totalItems / self::PAGE_SIZE));
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, [
            'options' => ['default' => 1, 'min_range' => 1],
        ]);
        $page = min((int) $page, $totalPages);

        return [
            'page' => $page,
            'page_size' => self::PAGE_SIZE,
            'total_pages' => $totalPages,
            'total_items' => $totalItems,
            'offset' => ($page - 1) * self::PAGE_SIZE,
        ];
    }

    protected function searchTerm(): string
    {
        return trim((string) ($_GET['q'] ?? ''));
    }

    protected function filterValue(string $key, array $allowedValues): string
    {
        $value = trim((string) ($_GET[$key] ?? ''));
        return in_array($value, $allowedValues, true) ? $value : '';
    }

    protected function dateFilterValue(string $key): string
    {
        $value = trim((string) ($_GET[$key] ?? ''));
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
    }

    protected function textFilterValue(string $key, int $maxLength = 100): string
    {
        $value = $_GET[$key] ?? '';
        if (!is_scalar($value)) {
            return '';
        }

        return substr(trim((string) $value), 0, $maxLength);
    }

    protected function sortData(array $allowedColumns, string $defaultSort, string $defaultDirection = 'asc'): array
    {
        $sort = $_GET['sort'] ?? $defaultSort;
        if (!is_string($sort) || !array_key_exists($sort, $allowedColumns)) {
            $sort = $defaultSort;
        }

        $direction = $_GET['dir'] ?? $defaultDirection;
        if (!is_string($direction) || !in_array($direction, ['asc', 'desc'], true)) {
            $direction = $defaultDirection;
        }

        return ['sort' => $sort, 'direction' => $direction, 'sort_fields' => $allowedColumns];
    }

    protected function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    protected function render(string $view, array $data = []): void
    {
        $this->startSession();
        $data['user_name'] = $data['user_name'] ?? ($_SESSION['user_name'] ?? null);
        $data['user_role'] = $data['user_role'] ?? ($_SESSION['user_role'] ?? null);
        $data['csrf_token'] = $this->csrfToken();
        $data['flash'] = $this->consumeFlash();

        $content = Flight::view()->fetch($view, $data);
        Flight::render('layout', array_merge($data, ['content' => $content]));
    }

    protected function requireAuth(): bool
    {
        $this->startSession();
        if (empty($_SESSION['user_id'])) {
            $this->addFlash('warning', 'Connectez-vous pour accéder à cette page.');
            Flight::app()->redirect('/login');
            return false;
        }

        return true;
    }

    protected function requireManager(): bool
    {
        if (!$this->requireAuth()) {
            return false;
        }

        if (!in_array($_SESSION['user_role'] ?? '', ['gestionnaire', 'administrateur'], true)) {
            Flight::response()->status(403);
            $this->render('403', ['page_title' => 'Accès refusé']);
            return false;
        }

        return true;
    }

    protected function requireAdministrator(): bool
    {
        if (!$this->requireAuth()) {
            return false;
        }

        if (($_SESSION['user_role'] ?? '') !== 'administrateur') {
            Flight::response()->status(403);
            $this->render('403', ['page_title' => 'Accès refusé']);
            return false;
        }

        return true;
    }

    protected function csrfToken(): string
    {
        $this->startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['csrf_token'];
    }

    protected function verifyCsrf(): bool
    {
        $this->startSession();
        $token = (string) (Flight::app()->request()->data->csrf_token ?? '');
        $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');

        if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
            Flight::response()->status(422);
            $this->render('erreur', [
                'page_title' => 'Formulaire expiré',
                'message' => 'Le formulaire a expiré ou est invalide. Revenez à la page précédente puis réessayez.',
            ]);
            return false;
        }

        return true;
    }

    protected function addFlash(string $type, string $message): void
    {
        $this->startSession();
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    protected function consumeFlash(): array
    {
        $this->startSession();
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);

        return is_array($messages) ? $messages : [];
    }

    protected function isManager(): bool
    {
        $this->startSession();
        return in_array($_SESSION['user_role'] ?? '', ['gestionnaire', 'administrateur'], true);
    }
}
