<?php

namespace App\Enums;

/**
 * Probleme, die der Verein selbst beheben kann. Seine Administratoren sehen
 * dazu einen Hinweis am Dashboard.
 */
enum ClubProblemHint: string
{
    case BirthdayRecipients = 'birthday_recipients';
    case MailAccount = 'mail_account';
    case ImapAccount = 'imap_account';
    case MailPosts = 'mail_posts';

    public function message(): string
    {
        return match ($this) {
            self::BirthdayRecipients => 'Geburtstagsliste und Geburtstags-Erinnerungen können nicht verschickt werden: In der Empfängergruppe ist niemand mit E-Mail-Adresse.',
            self::MailAccount => 'Euer Mailserver nimmt keine E-Mails an. Bitte prüft Server und Zugangsdaten. Der Hinweis verschwindet, sobald wieder eine E-Mail hinausgeht.',
            self::ImapAccount => 'Kopien gesendeter E-Mails können nicht in eurem Gesendet-Ordner abgelegt werden. Bitte prüft die Zugangsdaten. Der Hinweis verschwindet, sobald wieder eine Kopie ankommt.',
            self::MailPosts => 'Das Postfach für Homepage-Beiträge per E-Mail kann nicht abgerufen werden. Bitte prüft die Zugangsdaten.',
        };
    }

    public function routeName(): string
    {
        return match ($this) {
            self::MailPosts => 'homepage-admin.mail-posts',
            default => 'admin.settings.documents',
        };
    }
}
