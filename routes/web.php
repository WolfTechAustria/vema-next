<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\SupportLoginController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\BrandingController;
use App\Http\Controllers\CashBookController;
use App\Http\Controllers\CircularController;
use App\Http\Controllers\DemoModeController;
use App\Http\Controllers\FederationFileController;
use App\Http\Controllers\HomepagePreviewController;
use App\Http\Controllers\HomepageSeoController;
use App\Http\Controllers\InventoryPhotoController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MemberApplicationController;
use App\Http\Controllers\MemberAuthController;
use App\Http\Controllers\MemberCalendarController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberFileController;
use App\Http\Controllers\MemberImpersonationController;
use App\Http\Controllers\MemberPhotoController;
use App\Http\Controllers\MemberPortalDocumentController;
use App\Http\Controllers\MembershipFeePrescriptionController;
use App\Http\Controllers\SepaDebitController;
use App\Http\Controllers\UpdateNoticeController;
use App\Http\Controllers\UserManualController;
use App\Livewire\Admin\Settings\Application as ApplicationSettings;
use App\Livewire\Admin\Settings\Billing;
use App\Livewire\Admin\Settings\BoardFunctions;
use App\Livewire\Admin\Settings\DeleteClub;
use App\Livewire\Admin\Settings\Documents;
use App\Livewire\Admin\Settings\Federations;
use App\Livewire\Admin\Settings\MemberFields as MemberFieldSettings;
use App\Livewire\Admin\Settings\Sepa as SepaSettings;
use App\Livewire\Application\Form as ApplicationForm;
use App\Livewire\Application\Verify as ApplicationVerify;
use App\Livewire\Auth\TwoFactorSetup;
use App\Livewire\CashBook\Index as CashBookIndex;
use App\Livewire\CashBook\Years as CashBookYears;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Livewire\DutyPlan\Absences as DutyPlanAbsences;
use App\Livewire\DutyPlan\Index as DutyPlanIndex;
use App\Livewire\DutyPlan\SwapRequests as DutyPlanSwapRequests;
use App\Livewire\DutyPlan\Volunteers as DutyPlanVolunteers;
use App\Livewire\Events\Attendance as EventsAttendance;
use App\Livewire\Events\AttendanceStatistics as EventsAttendanceStatistics;
use App\Livewire\Events\Index as EventsIndex;
use App\Livewire\ExternalContacts\Index;
use App\Livewire\Federation\Clubs as FederationClubs;
use App\Livewire\Federation\Documents as FederationDocuments;
use App\Livewire\Federation\Inbox as FederationInbox;
use App\Livewire\Federation\Messages as FederationMessages;
use App\Livewire\Federation\Statistics as FederationStatistics;
use App\Livewire\Homepage\Content as HomepageContent;
use App\Livewire\Homepage\MailPosts as HomepageMailPosts;
use App\Livewire\Homepage\Notices as HomepageNotices;
use App\Livewire\Homepage\Pages\Index as HomepagePagesIndex;
use App\Livewire\Homepage\Posts\Edit as HomepagePostsEdit;
use App\Livewire\Homepage\Posts\Index as HomepagePostsIndex;
use App\Livewire\Homepage\Sections as HomepageSections;
use App\Livewire\Homepage\Seo as HomepageSeo;
use App\Livewire\Homepage\Settings as HomepageSettings;
use App\Livewire\Inventory\Form as InventoryForm;
use App\Livewire\Inventory\Index as InventoryIndex;
use App\Livewire\Inventory\Scan as InventoryScan;
use App\Livewire\Inventory\Show as InventoryShow;
use App\Livewire\Invoices\Articles\Index as InvoiceArticlesIndex;
use App\Livewire\Invoices\Create as InvoicesCreate;
use App\Livewire\Invoices\Index as InvoicesIndex;
use App\Livewire\Invoices\Recipients\Index as InvoiceRecipientsIndex;
use App\Livewire\Invoices\Show as InvoicesShow;
use App\Livewire\MemberAuth\Login;
use App\Livewire\MemberPortal\MyCirculars;
use App\Livewire\MemberPortal\MyDocuments;
use App\Livewire\MemberPortal\MyDuties as MemberPortalMyDuties;
use App\Livewire\MemberPortal\MyEvents;
use App\Livewire\MemberPortal\MyFees;
use App\Livewire\MemberPortal\MyInventory;
use App\Livewire\MemberPortal\Profile;
use App\Livewire\MemberPortal\SelectProfile;
use App\Livewire\Members\Applications as MemberApplicationsIndex;
use App\Livewire\Members\ApplicationShow as MemberApplicationShow;
use App\Livewire\Members\Birthdays as MembersBirthdays;
use App\Livewire\Members\Create as MembersCreate;
use App\Livewire\Members\Edit as MembersEdit;
use App\Livewire\Members\Index as MembersIndex;
use App\Livewire\Members\Show as MembersShow;
use App\Livewire\MembershipFees\Index as MembershipFeesIndex;
use App\Livewire\MembershipFees\SepaDebit as MembershipFeesSepaDebit;
use App\Livewire\News\Index as NewsIndex;
use App\Livewire\PushSettings;
use App\Livewire\Templates\Index as TemplatesIndex;
use App\Livewire\UserManual\Index as UserManualIndex;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', [HomepageSeoController::class, 'appRobots'])
    ->name('robots');

// „Als Verein anmelden“ aus dem Plattform-Admin (nur TENANCY_MODE=multi).
Route::get('/support-login', SupportLoginController::class)
    ->middleware(['signed', 'throttle:20,1'])
    ->name('support.login');

// Online-Mitgliedsanmeldung (öffentlich, auch angemeldet erreichbar).
Route::livewire('/anmeldung', ApplicationForm::class)
    ->name('application.form');

Route::livewire('/anmeldung/bestaetigen/{token}', ApplicationVerify::class)
    ->middleware('throttle:20,1')
    ->name('application.verify');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])
        ->name('password.request');

    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('/reset-password', [ResetPasswordController::class, 'store'])
        ->name('password.update');
});

// Auch für angemeldete Funktionäre: Viele sind zugleich Mitglied.
Route::livewire('/member/login', Login::class)
    ->middleware(['guest:member', 'feature:member_portal'])
    ->name('member.login');

Route::get('/member/login/{token}', [MemberAuthController::class, 'magicLogin'])
    ->middleware('feature:member_portal')
    ->name('member.magic-login');

Route::middleware('guest')->group(function () {
    Route::get('/login/bestaetigen', [TwoFactorChallengeController::class, 'create'])
        ->name('two-factor.challenge');

    Route::post('/login/bestaetigen', [TwoFactorChallengeController::class, 'store'])
        ->middleware('throttle:20,1');

    Route::post('/login/bestaetigen/neuer-code', [TwoFactorChallengeController::class, 'resend'])
        ->middleware('throttle:5,1')
        ->name('two-factor.resend');
});

Route::middleware(['auth', 'active.staff'])->group(function () {
    Route::livewire('/zwei-faktor', TwoFactorSetup::class)
        ->name('two-factor.setup');
});

Route::middleware(['auth', 'active.staff', 'two-factor'])->group(function () {

    Route::get('/', fn () => redirect()->route('dashboard'));

    Route::livewire('/anleitung', UserManualIndex::class)
        ->name('user-manual');

    Route::livewire('/benachrichtigungen', PushSettings::class)
        ->name('notifications');

    Route::get('/anleitung/bilder/{image}', [UserManualController::class, 'image'])
        ->where('image', '[A-Za-z0-9_-]+\.png')
        ->name('user-manual.image');

    Route::post('/demo/enter', [DemoModeController::class, 'enter'])
        ->middleware('feature:test_mode')
        ->name('demo.enter');

    Route::post('/demo/leave', [DemoModeController::class, 'leave'])
        ->name('demo.leave');

    Route::livewire('/dashboard', DashboardIndex::class)
        ->name('dashboard');

    Route::livewire('/members', MembersIndex::class)
        ->name('members.index');

    Route::livewire('/members/create', MembersCreate::class)
        ->name('members.create');

    Route::livewire('/members/applications', MemberApplicationsIndex::class)
        ->name('members.applications.index');

    Route::livewire('/members/applications/{application}', MemberApplicationShow::class)
        ->name('members.applications.show');

    Route::get('/members/applications/{application}/pdf', [MemberApplicationController::class, 'pdf'])
        ->name('members.applications.pdf');

    Route::livewire('/members/birthdays', MembersBirthdays::class)
        ->name('members.birthdays');

    Route::get('/members/birthdays/pdf', [MemberController::class, 'downloadBirthdaysPdf'])
        ->name('members.birthdays.pdf');

    Route::livewire('/members/{member}', MembersShow::class)
        ->name('members.show');

    Route::livewire('/members/{member}/edit', MembersEdit::class)
        ->name('members.edit');

    Route::post('/members/{member}/als-mitglied', [MemberImpersonationController::class, 'start'])
        ->middleware(['admin', 'feature:member_portal'])
        ->name('members.impersonate');

    Route::get('/member-files/{memberFile}', [MemberFileController::class, 'show'])
        ->name('member-files.show');

    Route::get('/members/{member}/photo', [MemberPhotoController::class, 'show'])
        ->name('members.photo');

    Route::livewire('/duty-plan', DutyPlanIndex::class)
        ->middleware('feature:duty_plan')
        ->name('duty-plan.index');

    Route::livewire('/duty-plan/volunteers', DutyPlanVolunteers::class)
        ->middleware('feature:duty_plan')
        ->name('duty-plan.volunteers');

    Route::livewire('/duty-plan/absences', DutyPlanAbsences::class)
        ->middleware('feature:duty_plan')
        ->name('duty-plan.absences');

    Route::livewire('/duty-plan/tausch', DutyPlanSwapRequests::class)
        ->middleware('feature:duty_plan')
        ->name('duty-plan.swaps');

    Route::livewire('/events', EventsIndex::class)
        ->middleware('feature:events')
        ->name('events.index');

    Route::livewire('/events/anwesenheit', EventsAttendanceStatistics::class)
        ->middleware(['feature:events', 'attendance'])
        ->name('events.attendance-statistics');

    Route::livewire('/events/{event}/anwesenheit', EventsAttendance::class)
        ->middleware(['feature:events', 'attendance'])
        ->name('events.attendance');

    Route::livewire('/membership-fees', MembershipFeesIndex::class)
        ->middleware('invoices')
        ->name('membership-fees.index');

    Route::livewire('/membership-fees/{year}/lastschrift', MembershipFeesSepaDebit::class)
        ->middleware(['invoices', 'feature:sepa_direct_debit'])
        ->name('membership-fees.sepa');

    Route::get('/membership-fees/lastschrift/{run}/datei', [SepaDebitController::class, 'download'])
        ->middleware(['invoices', 'feature:sepa_direct_debit'])
        ->name('membership-fees.sepa.download');

    Route::livewire('/templates', TemplatesIndex::class)
        ->middleware('feature:templates')
        ->name('templates.index');

    Route::get('/membership-fees/{entry}/prescription', [MembershipFeePrescriptionController::class, 'download'])
        ->middleware('invoices')
        ->name('membership-fees.prescription');

    Route::get('/templates/{template}/preview', [MembershipFeePrescriptionController::class, 'preview'])
        ->middleware('feature:templates')
        ->name('templates.preview');

    Route::get('/membership-fees/{year}/prescriptions', [MembershipFeePrescriptionController::class, 'downloadAll'])
        ->middleware('invoices')
        ->name('membership-fees.prescriptions.all');

    Route::get('/membership-fees/prescriptions/selected', [MembershipFeePrescriptionController::class, 'downloadSelected'])
        ->middleware('invoices')
        ->name('membership-fees.prescriptions.selected');

    Route::get('/membership-fee-prescriptions/{prescription}/pdf', [MembershipFeePrescriptionController::class, 'showStoredPdf'])
        ->middleware('invoices')
        ->name('membership-fee-prescriptions.pdf');

    Route::get('/membership-fees/reminders/selected', [MembershipFeePrescriptionController::class, 'downloadSelectedReminders'])
        ->middleware('invoices')
        ->name('membership-fees.reminders.selected');

    Route::get('/membership-fees/{year}/open-overview', [MembershipFeePrescriptionController::class, 'downloadOpenOverview'])
        ->middleware('invoices')
        ->name('membership-fees.open-overview');

    Route::get('/members/pdf/overview', [MemberController::class, 'downloadOverview'])
        ->name('members.pdf.overview');

    Route::livewire('/external-contacts', Index::class)
        ->middleware('feature:recipient_groups')
        ->name('external-contacts.index');

    Route::livewire('/circulars', App\Livewire\Circulars\Index::class)
        ->name('circulars.index');

    Route::get('/circulars/{circular}/recipient/{member}/preview', [CircularController::class, 'previewRecipient'])
        ->name('circulars.recipient.preview');

    Route::get('/circulars/letter-preview/{member}', [CircularController::class, 'previewLetter'])
        ->name('circulars.letter-preview');

    Route::get('/circulars/{circular}/post-pdf', [CircularController::class, 'downloadPostBatch'])
        ->name('circulars.post-pdf');

    Route::post('/circulars/{circular}/recipients/{recipient}/test-mail', [CircularController::class, 'sendTestMail'])
        ->name('circulars.test-mail');

    Route::post('/circulars/{circular}/send-emails', [CircularController::class, 'sendAllEmails'])
        ->name('circulars.send-emails');

    Route::post('/circulars/{circular}/mark-post-sent', [CircularController::class, 'markPostAsSent'])
        ->name('circulars.mark-post-sent');

    Route::get('/circulars/{circular}/recipients/{recipient}/email', [CircularController::class, 'showEmail'])
        ->name('circulars.email-preview');

    Route::get('/circular-attachments/{attachment}', [CircularController::class, 'showAttachment'])
        ->name('circular-attachments.show');

    Route::livewire('/recipient-groups', App\Livewire\RecipientGroups\Index::class)
        ->middleware('feature:recipient_groups')
        ->name('recipient-groups.index');

    Route::livewire('/skills', App\Livewire\Skills\Index::class)
        ->middleware('feature:duty_plan')
        ->name('skills.index');

    Route::middleware(['feature:inventory', 'inventory'])
        ->prefix('material')
        ->name('inventory.')
        ->group(function () {
            Route::livewire('/', InventoryIndex::class)
                ->name('index');

            Route::livewire('/neu', InventoryForm::class)
                ->name('create');

            Route::livewire('/scannen', InventoryScan::class)
                ->name('scan');

            Route::livewire('/{item}', InventoryShow::class)
                ->name('show');

            Route::livewire('/{item}/bearbeiten', InventoryForm::class)
                ->name('edit');

            Route::get('/{item}/foto', [InventoryPhotoController::class, 'show'])
                ->name('photo');
        });

    Route::middleware(['homepage.manage', 'feature:homepage'])
        ->prefix('homepage')
        ->name('homepage-admin.')
        ->group(function () {
            Route::livewire('/posts', HomepagePostsIndex::class)
                ->name('posts.index');

            Route::livewire('/posts/create', HomepagePostsEdit::class)
                ->name('posts.create');

            Route::livewire('/posts/{post}/edit', HomepagePostsEdit::class)
                ->name('posts.edit');

            Route::get('/posts/{post}/preview', [HomepagePreviewController::class, 'post'])
                ->name('posts.preview');

            Route::livewire('/pages', HomepagePagesIndex::class)
                ->name('pages.index');

            Route::livewire('/pages/{page}/sections', HomepageSections::class)
                ->name('pages.sections');

            Route::livewire('/about', HomepageSections::class)
                ->name('about');

            Route::livewire('/settings', HomepageSettings::class)
                ->name('settings');

            Route::livewire('/content', HomepageContent::class)
                ->name('content');

            Route::livewire('/mail', HomepageMailPosts::class)
                ->name('mail-posts');

            Route::livewire('/notices', HomepageNotices::class)
                ->name('notices');

            Route::livewire('/seo', HomepageSeo::class)
                ->name('seo');
        });

    Route::livewire('/users', App\Livewire\Admin\Users\Index::class)
        ->middleware('admin')
        ->name('admin.users.index');

    Route::livewire('/settings', App\Livewire\Admin\Settings\Index::class)
        ->middleware('admin')
        ->name('admin.settings.index');

    Route::livewire('/settings/documents', Documents::class)
        ->middleware('admin')
        ->middleware('feature:templates')
        ->name('admin.settings.documents');

    Route::get('/settings/documents/signature/{number}', [BrandingController::class, 'signature'])
        ->middleware('admin')
        ->middleware('feature:templates')
        ->whereIn('number', ['1', '2'])
        ->name('admin.settings.documents.signature');

    Route::livewire('/settings/board-functions', BoardFunctions::class)
        ->middleware('admin')
        ->name('admin.settings.board-functions');

    // Neuigkeiten zu VEMA (Plattform; eigene Installation mit Feed-Schlüssel).
    Route::livewire('/neuigkeiten', NewsIndex::class)
        ->middleware('admin')
        ->name('news.index');

    Route::livewire('/settings/member-fields', MemberFieldSettings::class)
        ->middleware('admin')
        ->middleware('feature:member_fields')
        ->name('admin.settings.member-fields');

    Route::livewire('/settings/application', ApplicationSettings::class)
        ->middleware('admin')
        ->name('admin.settings.application');

    Route::livewire('/settings/sepa', SepaSettings::class)
        ->middleware('admin')
        ->middleware('feature:sepa_direct_debit')
        ->name('admin.settings.sepa');

    // Paket buchen und bezahlen (nur Plattformbetrieb).
    Route::livewire('/settings/billing', Billing::class)
        ->middleware('admin')
        ->name('admin.settings.billing');

    // Verein samt aller Daten löschen (nur Plattformbetrieb).
    Route::livewire('/settings/delete-club', DeleteClub::class)
        ->middleware('admin')
        ->name('admin.settings.delete-club');

    Route::livewire('/settings/federations', Federations::class)
        ->middleware('admin')
        ->name('admin.settings.federations');

    // Verbandszentrale (Paket Verband, nur Plattformbetrieb).
    Route::livewire('/federation/clubs', FederationClubs::class)
        ->middleware('feature:federation')
        ->name('federation.clubs');

    Route::livewire('/federation/statistics', FederationStatistics::class)
        ->middleware('feature:federation')
        ->name('federation.statistics');

    Route::livewire('/federation/messages', FederationMessages::class)
        ->middleware('feature:federation')
        ->name('federation.messages');

    Route::livewire('/federation/documents', FederationDocuments::class)
        ->middleware('feature:federation')
        ->name('federation.documents');

    // Mitteilungen und Dokumente der Verbände, denen der Verein angehört.
    Route::livewire('/verband', FederationInbox::class)
        ->name('federation-inbox');

    Route::get('/federation-files/{federationFile}', [FederationFileController::class, 'show'])
        ->name('federation-files.show');

    Route::livewire('/activity-log', App\Livewire\Admin\ActivityLog\Index::class)
        ->middleware('admin')
        ->middleware('feature:activity_log')
        ->name('admin.activity-log.index');

    Route::livewire('/cash-book', CashBookIndex::class)
        ->middleware('invoices')
        ->name('cash-book.index');

    Route::livewire('/cash-book/years', CashBookYears::class)
        ->middleware('invoices')
        ->name('cash-book.years');

    Route::get('/cash-book/years/{year}/report', [CashBookController::class, 'report'])
        ->middleware('invoices')
        ->name('cash-book.report');

    Route::get('/cash-book/attachments/{attachment}', [CashBookController::class, 'showAttachment'])
        ->middleware('invoices')
        ->name('cash-book.attachments.show');

    Route::livewire('/invoices', InvoicesIndex::class)
        ->middleware('invoices')
        ->middleware('feature:invoices')
        ->name('invoices.index');

    Route::livewire('/invoices/create', InvoicesCreate::class)
        ->middleware('invoices')
        ->middleware('feature:invoices')
        ->name('invoices.create');

    Route::livewire('/invoices/{invoice}/edit', InvoicesCreate::class)
        ->middleware('invoices')
        ->middleware('feature:invoices')
        ->name('invoices.edit');

    Route::livewire('/invoices/{invoice}', InvoicesShow::class)
        ->middleware('invoices')
        ->middleware('feature:invoices')
        ->name('invoices.show');

    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])
        ->middleware('invoices')
        ->middleware('feature:invoices')
        ->name('invoices.pdf');

    Route::get('/invoice-reminders/{reminder}/pdf', [InvoiceController::class, 'downloadReminderPdf'])
        ->middleware('invoices')
        ->middleware('feature:invoices')
        ->name('invoice-reminders.pdf');

    Route::livewire('/invoice-recipients', InvoiceRecipientsIndex::class)
        ->middleware('invoices')
        ->middleware('feature:invoices')
        ->name('invoice-recipients.index');

    Route::livewire('/invoice-articles', InvoiceArticlesIndex::class)
        ->middleware('invoices')
        ->middleware('feature:invoices')
        ->name('invoice-articles.index');

    Route::post('/logout', [LoginController::class, 'destroy'])
        ->name('logout');
});

Route::middleware(['auth:member', 'feature:member_portal', 'member.profile'])->group(function () {
    Route::livewire('/member/profile', Profile::class)
        ->name('member.profile');

    Route::livewire('/member/select-profile', SelectProfile::class)
        ->name('member.select-profile');

    Route::livewire('/member/benachrichtigungen', PushSettings::class)
        ->name('member.notifications');

    Route::post('/member/logout', [MemberAuthController::class, 'logout'])
        ->name('member.logout');

    Route::post('/member/zurueck-zur-verwaltung', [MemberImpersonationController::class, 'stop'])
        ->name('member.impersonation.stop');

    Route::livewire('/member/duties', MemberPortalMyDuties::class)
        ->name('member.duties');

    Route::livewire('/member/events', MyEvents::class)
        ->middleware('feature:events')
        ->name('member.events');

    Route::livewire('/member/fees', MyFees::class)
        ->name('member.fees');

    Route::get('/member/fees/documents/{prescription}', [MemberPortalDocumentController::class, 'feeDocument'])
        ->name('member.fees.document');

    Route::livewire('/member/circulars', MyCirculars::class)
        ->name('member.circulars');

    Route::get('/member/circulars/{circular}/pdf', [MemberPortalDocumentController::class, 'circularPdf'])
        ->name('member.circulars.pdf');

    Route::get('/member/circulars/attachments/{attachment}', [MemberPortalDocumentController::class, 'circularAttachment'])
        ->name('member.circulars.attachment');

    Route::livewire('/member/documents', MyDocuments::class)
        ->name('member.documents');

    Route::get('/member/documents/{memberFile}', [MemberPortalDocumentController::class, 'memberFile'])
        ->name('member.documents.file');

    Route::get('/member/photo', [MemberPhotoController::class, 'own'])
        ->name('member.photo');

    Route::livewire('/member/material', MyInventory::class)
        ->middleware('feature:inventory')
        ->name('member.inventory');

    Route::get('/member/material/{item}/foto', [InventoryPhotoController::class, 'own'])
        ->middleware('feature:inventory')
        ->name('member.inventory.photo');
});

// Pfad bleibt aus Kompatibilität ".../duty/...", damit bestehende Abos weiterlaufen.
Route::get('/calendar/duty/{token}.ics', [MemberCalendarController::class, 'show'])
    ->name('member-calendar.ical');

Route::get('/calendar/shared/{token}.ics', [MemberCalendarController::class, 'shared'])
    ->name('member-calendar.shared');

// Hinweis auf geplante Updates, ohne Sitzung und Vereinsdatenbank (nur vemat.at).
if (config('tenancy.mode') === 'multi') {
    Route::get('/update-hinweis', UpdateNoticeController::class)
        ->withoutMiddleware('web')
        ->middleware('throttle:60,1')
        ->name('update-notice');
}

Route::get('/manifest.webmanifest', [BrandingController::class, 'manifest'])
    ->name('manifest');

Route::get('/branding/logo', [BrandingController::class, 'logo'])
    ->name('branding.logo');

Route::get('/favicon.ico', [BrandingController::class, 'favicon'])
    ->name('favicon');

Route::get('/branding/icon-{size}.png', [BrandingController::class, 'icon'])
    ->whereIn('size', ['32', '180', '192', '512'])
    ->name('branding.icon');
