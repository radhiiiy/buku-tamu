<?php

return [
    'greeting' => 'Hi, I\'m Trivi! Welcome to :office. How can I help with your visit?',

    'q' => [
        'booking' => 'How to book a visit',
        'slots' => 'Available times',
        'visit' => 'Visit now',
        'contact' => 'Contact reception',
    ],

    'action' => [
        'visit' => 'Open guest book',
        'booking' => 'Start booking',
    ],

    'ui' => [
        'title' => 'TRIMAS AI Assistant',
        'subtitle' => 'Virtual assistant',
        'online' => 'Online',
        'launcher' => 'Ask assistant',
        'placeholder' => 'Type your question…',
        'send' => 'Send',
        'close' => 'Close chat',
        'restart' => 'Restart conversation',
        'scroll' => 'Jump to latest message',
        'error' => 'Sorry, the assistant is busy. Please try again shortly, or contact reception.',
        'note' => 'The assistant can make mistakes. For important matters, contact reception.',
    ],

    'full' => 'full',
    'no_data' => 'no data',

    'days' => [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'],

    'rules' => [
        'greeting' => 'Hi, I\'m Trivi! Welcome to :office. How can I help with your visit?',
        'visit' => "To visit right now without a booking:\n1. Open the visit page with the button below.\n2. Enter your name, WhatsApp number, purpose, and who you want to meet.\n3. Submit and wait for reception to confirm.",
        'booking' => "Sure! You can book a visit in these steps:\n1. Choose a date.\n2. Choose an available time.\n3. Fill in your details and purpose.\n4. Choose the employee you want to meet.\n\nYour booking is then sent to reception for approval and you will be notified on WhatsApp.\n\nTimes still available:\n:slots",
        'availability' => "Times still available (an employee is free):\n:slots\n\nPick the time you like with the booking button below.",
        'hours' => 'Booking is available on :days, with start times :slots (WIB, 1 hour each). Bookings cannot be made for today.',
        'status' => 'After you submit a booking, reception will confirm it and you will be notified on WhatsApp. Your booking code (BKG-xxxx) is on the receipt page after submitting, so keep a screenshot. To check the status, contact reception at :email.',
        'privacy' => 'Your data is only used for your visit and is only seen by office staff. I do not ask for personal data in this chat.',
        'change' => 'To cancel or change a schedule, please contact reception at :email and mention your booking code.',
        'contact' => 'You can reach reception at :email. Location: :address.',
        'host' => 'For that, you can meet :host. I will prepare the form with the purpose ":purpose". Please double-check before submitting.',
        'fallback' => 'Sorry, I did not quite understand. I can help with how to visit, how to book, available times, or who you can meet. For anything else, contact reception at :email.',
    ],
];
