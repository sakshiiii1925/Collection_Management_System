<?php

return [

    'support' => [
        'email' => env('HELP_SUPPORT_EMAIL'),
        'phone' => env('HELP_SUPPORT_PHONE'),
        'hours' => env('HELP_SUPPORT_HOURS'),
    ],

    'categories' => [
        'signin'   => ['label' => 'Signing in',       'icon' => 'bi-box-arrow-in-right'],
        'password' => ['label' => 'Password',         'icon' => 'bi-key'],
        'account'  => ['label' => 'Account & access', 'icon' => 'bi-person-badge'],
        'trouble'  => ['label' => 'Troubleshooting',  'icon' => 'bi-tools'],
    ],

    // Short tips shown in the popup on the login page
    'quick_tips' => [
        'Sign in with your registered email address or your 10-digit mobile number.',
        'Passwords are case-sensitive. Use the eye icon to check what you typed.',
        'There is no self-service reset. Ask your HR Executive or administrator to reset your password.',
        'If you see "no assigned dashboard role", ask an administrator to assign a role to your account.',
    ],

    'faqs' => [
        [
            'category' => 'signin',
            'q' => 'How do I sign in?',
            'a' => 'Enter your registered email address <strong>or</strong> your 10-digit mobile number in the first field, type your password, and click <strong>Sign In</strong>. You will be taken to the dashboard for your role.',
        ],
        [
            'category' => 'signin',
            'q' => 'Can I sign in with my mobile number?',
            'a' => 'Yes. Enter exactly 10 digits, with no spaces, dashes or +91. Mobile sign-in only works if the number is saved on your login and your employee record is marked active.',
        ],
        [
            'category' => 'signin',
            'q' => 'What does "Remember me" do?',
            'a' => 'It keeps you signed in on this browser after you close it. Use it only on your own device, never on a shared or public computer.',
        ],
        [
            'category' => 'signin',
            'q' => 'Which dashboard will I see after signing in?',
            'a' => 'Your dashboard depends on the role assigned to your account: Super Admin, Manager, Branch Manager, Product Manager, TCO Manager, TCO, FOS, Team Leader or HR Executive. You cannot choose it yourself. An administrator assigns it.',
        ],
        [
            'category' => 'password',
            'q' => 'I forgot my password. How do I reset it?',
            'a' => 'CAMS does not have a self-service "Forgot password" option. Contact your HR Executive or system administrator and ask them to set a new password for your login.',
        ],
        [
            'category' => 'password',
            'q' => 'How do I change my password after signing in?',
            'a' => 'Once you are signed in, open the <strong>Change Password</strong> page, enter your current password, then your new one. Any logged-in user can do this.',
        ],
        [
            'category' => 'password',
            'q' => 'Is my password case-sensitive?',
            'a' => 'Yes. Check that Caps Lock is off and use the eye icon in the password field to see exactly what you typed.',
        ],
        [
            'category' => 'account',
            'q' => 'Who creates my login?',
            'a' => 'Logins are created by an authorised administrator or HR Executive from the employee record. If you are a new joiner and cannot sign in yet, ask them to create your login.',
        ],
        [
            'category' => 'account',
            'q' => 'Why was my account deactivated?',
            'a' => 'Accounts that are marked inactive, or linked to an employee who is no longer active, cannot sign in. Please contact HR or your administrator to confirm your status.',
        ],
        [
            'category' => 'account',
            'q' => 'I need access to more features. What should I do?',
            'a' => 'Access depends on your role and its permissions. Ask your manager to request the change from a Super Admin.',
        ],
        [
            'category' => 'trouble',
            'q' => '"Email / Mobile Number or Password is incorrect"',
            'a' => 'Check for typing mistakes, extra spaces and Caps Lock. If you use your mobile number, confirm it is 10 digits. If it still fails, your account may be inactive or the password may need resetting. Contact your administrator.',
        ],
        [
            'category' => 'trouble',
            'q' => '"Enter a valid email address or 10-digit mobile number"',
            'a' => 'The first field accepts either a valid email address or exactly 10 digits. Remove any spaces, country code (+91) or dashes and try again.',
        ],
        [
            'category' => 'trouble',
            'q' => '"Your account does not have an assigned dashboard role"',
            'a' => 'Your login exists but no role has been assigned to it yet. Ask an administrator to assign a role, then sign in again.',
        ],
        [
            'category' => 'trouble',
            'q' => 'The page expired or sign-in keeps failing with no clear error',
            'a' => 'Refresh the login page and try again. If it keeps happening, clear your browser cookies for this site or try a private/incognito window, then contact support.',
        ],
    ],
];