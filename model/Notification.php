<?php
/**
 * Notification envoyée à un utilisateur (inscription confirmée, match qui commence…).
 */
class Notification
{
    public int $id;
    public int $utilisateurId;
    public string $message;
    public string $dateEnvoi;
    public bool $lue;
    public ?string $lien;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->utilisateurId = (int) $ligne['utilisateurId'];
        $this->message = (string) $ligne['message'];
        $this->dateEnvoi = (string) $ligne['dateEnvoi'];
        $this->lue = (bool) ($ligne['lue'] ?? false);
        $this->lien = $ligne['lien'] ?? null;
    }
}
