<?php
header("Content-Type: text/plain; charset=UTF-8");

if (!isset($_POST['question']) || trim($_POST['question']) === '') {
    echo "Please type a question so I can assist you 😊";
    exit;
}

$question = strtolower(trim($_POST['question']));

function includes($question, $keywords) {
    foreach ($keywords as $word) {
        if (strpos($question, $word) !== false) return true;
    }
    return false;
}

if (includes($question, ['hello', 'hi', 'hey', 'good morning', 'good afternoon'])) {
    echo "Hi there 👋! How can I assist you today? I can help you with bookings, schedules, payments, or general MMBC info.";
}
elseif (includes($question, ['book', 'reserve', 'ticket', 'how to buy'])) {
    echo "🎟️ To book a ticket, go to *Book Now*, select your route and preferred schedule, fill in your details, and confirm your payment. You’ll receive a confirmation right away!";
}
elseif (includes($question, ['schedule', 'time', 'departure', 'arrival'])) {
    echo "🕒 You can view updated schedules on the *Available Buses* section. We recommend checking at least a few hours before departure, as schedules may change depending on weather or terminal traffic.";
}
elseif (includes($question, ['payment', 'gcash', 'maya', 'card', 'pay'])) {
    echo "💰 You can pay through GCash, Maya, debit/credit card, or partner payment centers. After successful payment, your e-ticket will automatically appear in your account under *My Bookings*.";
}
elseif (includes($question, ['terminal', 'where', 'location', 'address'])) {
    echo "📍 The MMBC main terminal is located at **Ayala Center, Cebu City**. You can also check other pickup points and drop-off terminals on the booking page when selecting your route.";
}
elseif (includes($question, ['luggage', 'baggage', 'bag', 'package'])) {
    echo "🧳 Each passenger can bring one hand-carry bag and one luggage up to 20kg for free. Extra or oversized luggage may require an additional fee at check-in.";
}
elseif (includes($question, ['seat', 'seating', 'choose seat'])) {
    echo "🪑 You can select your preferred seat when booking your ticket. If your chosen seat is unavailable, the system will automatically assign the next best available one.";
}
elseif (includes($question, ['lost', 'ticket', 'missing'])) {
    echo "😟 Don’t worry! You can re-download your ticket anytime under *My Bookings*. If it’s missing, please contact MMBC Support and we’ll resend it to your registered email.";
}
elseif (includes($question, ['contact', 'support', 'help', 'customer service'])) {
    echo "📞 You can reach MMBC Support via email at **support@mmbc.ph** or call **(032) 555-8832**. Support is available 7:00 AM - 10:00 PM daily.";
}
elseif (includes($question, ['price', 'fare', 'cost'])) {
    echo "💸 Fares vary by route and schedule. You can check the total fare before confirming your booking. Discounts are available for senior citizens, PWDs, and students with valid ID.";
}
elseif (includes($question, ['policy', 'rules', 'regulation', 'terms'])) {
    echo "📘 MMBC Policies: Please arrive 30 minutes before departure, bring a valid ID, and follow onboard safety instructions. Refunds are only allowed if cancellations are made at least 24 hours before departure.";
}
elseif (includes($question, ['wifi', 'comfort', 'amenities', 'aircon'])) {
    echo "🚌 MMBC buses feature comfortable reclining seats, air conditioning, WiFi, and onboard entertainment on select routes!";
}
elseif (includes($question, ['late', 'delay', 'missed', 'departed'])) {
    echo "⏰ If you miss your bus, your ticket may be forfeited based on our departure policy. However, you can contact MMBC Support immediately to check if rebooking is possible.";
}
elseif (includes($question, ['promo', 'discount', 'offer'])) {
    echo "🎉 MMBC occasionally offers promos and discounts! Follow our official Facebook page or check the *Promotions* section in your dashboard for updates.";
}
elseif (includes($question, ['thank', 'thanks', 'thank you'])) {
    echo "You’re very welcome! 😊 Glad to help. Is there anything else you’d like to know about MMBC?";
}
elseif (includes($question, ['who are you', 'what are you', 'assistant'])) {
    echo "🤖 I’m the MMBC Virtual Assistant — your travel companion! I can help you with booking, schedules, payments, terminals, and general MMBC information.";
}
else {
    echo "🤔 I’m not sure about that yet, but I can help with bookings, schedules, fares, or terminals. Try asking things like 'How do I cancel my ticket?' or 'Where is the terminal located?'.";
}
?>
