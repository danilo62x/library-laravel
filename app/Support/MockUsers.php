<?php

namespace App\Support;

/**
 * Autenticação fictícia (espelha library/react src/stores/auth.ts).
 *
 * Qualquer e-mail/senha não vazios entram. A conta sugerida na tela de login
 * é bibliotecario@acervo.com / demo123.
 */
class MockUsers
{
    public const DEMO_EMAIL = 'bibliotecario@acervo.com';

    public const DEMO_PASSWORD = 'demo123';

    /**
     * @return array{id:int,name:string,email:string,role:string,organization:string,registration:string}|null
     */
    public function authenticate(string $email, string $password): ?array
    {
        if ($email === '' || $password === '') {
            return null;
        }

        $isDemo = $email === self::DEMO_EMAIL;
        $handle = explode('@', $email)[0] ?: 'Bibliotecario';
        $raw = trim((string) preg_replace('/[._-]/', ' ', $handle)) ?: 'Bibliotecario';
        $name = $isDemo ? 'Marina Aguiar' : mb_strtoupper(mb_substr($raw, 0, 1)).mb_substr($raw, 1);

        return [
            'id' => 1,
            'name' => $name,
            'email' => $email,
            'role' => 'Bibliotecária-chefe',
            'organization' => 'Biblioteca Acervo',
            'registration' => 'CRB-8 7.412',
        ];
    }

    /** @return array<string,mixed> */
    public function register(string $name, string $email): array
    {
        return [
            'id' => 1,
            'name' => $name,
            'email' => $email,
            'role' => 'Auxiliar de biblioteca',
            'organization' => '',
            'registration' => '',
        ];
    }
}
