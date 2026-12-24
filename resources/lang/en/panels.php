<?php

declare(strict_types=1);

return [
    // Signing in
    'back_to_sign_in' => 'Back to sign in',
    'current_password' => 'Current password',
    'current_password_needed' => 'Enter your current password to change your email address or password.',
    'email' => 'Email',
    'forgot' => 'Forgot your password?',
    'forgot_intro' => 'Enter your email address, and we\'ll send you a link to choose a new password.',
    'forgot_sent' => 'Check your email',
    'forgot_sent_text' => 'If :email has an account, a link to choose a new password is on its way.',
    'have_account' => 'Sign in instead',
    'link_expired' => 'This link has expired or was already used. Ask for a new one.',
    'name' => 'Name',
    'new_link' => 'Send a new link',
    'new_password' => 'New password',
    'new_password_title' => 'Choose a new password',
    'password' => 'Password',
    'password_changed' => 'Password changed. Sign in with the new one.',
    'register' => 'Create account',
    'remember' => 'Keep me signed in',
    'save_password' => 'Save password',
    'send_link' => 'Send link',
    'sign_in' => 'Sign in',
    'sign_in_failed' => 'This email address and password don\'t match an account that can sign in here.',
    'sign_in_intro' => 'to continue to :panel',
    'sign_out' => 'Sign out',
    'signed_in_as' => 'Signed in as :name',
    'too_many' => 'Too many attempts. Try again in :seconds seconds.',

    // Verifying an address
    'change_stopped' => 'The change was stopped',
    'change_stopped_text' => 'Your email address stays the same. If you didn\'t ask for the change, choose a new password too.',
    'email_change_sent' => 'Open the link we sent to :email to finish the change.',
    'email_changed' => 'Email address changed',
    'stop_change' => 'Keep my email address',
    'stop_change_intro' => 'Someone asked to change the email address of your account. Stop it here if that wasn\'t you.',
    'verified' => 'Email address confirmed',
    'verify' => 'Confirm your email address',
    'verify_again' => 'Send it again',
    'verify_intro' => 'Open the link we sent to :email.',
    'verify_nothing' => 'Nothing there? Look in your spam folder too.',
    'verify_sent' => 'Email sent',

    // Profile
    'about_you' => 'About you',
    'confirm_it_is_you' => 'Confirm it\'s you',
    'confirm_it_is_you_hint' => 'Only needed when you change your email address or password.',
    'password_hint' => 'Changing it signs you out everywhere else.',
    'profile' => 'Your profile',
    'profile_saved' => 'Profile saved',
    'save' => 'Save',

    // The panel
    'dashboard' => 'Dashboard',
    'no_widgets' => 'Nothing here yet',
    'no_widgets_text' => 'This dashboard has nothing to show you.',
    'section' => 'In this section',
    'welcome' => 'Welcome, :name',
    'welcome_nameless' => 'Welcome',
    'welcome_text' => 'You\'re signed in to :panel.',

    // Whole pages for errors: title and text
    'errors' => [
        403 => ['You can\'t open this page', 'Your account doesn\'t have access. If you need it, ask whoever manages :panel.'],
        404 => ['Page not found', 'It may have been moved or deleted.'],
        419 => ['This page has been open for too long', 'Go back, reload it and try again.'],
        429 => ['Too many requests', 'Wait a minute and try again.'],
        503 => ['Back soon', ':panel is being worked on. Try again in a few minutes.'],
        'client' => ['That didn\'t work', 'The request couldn\'t be handled.'],
        'server' => ['Something went wrong', 'It isn\'t you. Try again in a moment.'],
    ],
    'go_home' => 'Go to :panel',

    // Short messages when a click fails
    'failed' => [
        403 => 'You don\'t have access to this.',
        404 => 'This no longer exists.',
        419 => 'This page has been open for too long. Reload it to go on.',
        429 => 'Too many requests. Wait a minute and try again.',
        503 => 'We\'re working on it. Try again in a few minutes.',
        'other' => 'Something went wrong. Try again.',
        'offline' => 'You\'re offline. Try again once you\'re connected.',
        'online' => 'You\'re back online.',
        'reload' => 'Reload',
    ],

    // Emails
    'mail' => [
        'changed_not_you' => 'If that wasn\'t you, contact us right away.',
        'changed_text' => 'The email address of your account was changed to :email.',
        'changing_action' => 'Keep my email address',
        'changing_not_you' => 'If that was you, you don\'t have to do anything. If not, stop it here and choose a new password:',
        'changing_subject' => 'The email address of your account',
        'changing_text' => 'Someone asked to change the email address of your account to :email.',
        'confirm_action' => 'Confirm email address',
        'confirm_not_you' => 'If you didn\'t ask for this, you can ignore this email.',
        'confirm_subject' => 'Confirm your new email address',
        'confirm_text' => 'Open this link to use this address for your account. It works for an hour.',
    ],
];
