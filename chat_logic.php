<?php
/* Rule-based chatbot: answers only from information stored in the database.
   It does not diagnose or prescribe. */
function chat_reply(string $msg): string {
    $t = ' '.mb_strtolower($msg).' ';
    $has = fn(string $re) => preg_match('/'.$re.'/u', $t) === 1;
    $ask = 'Please consult a pharmacist or doctor.';

    if ($has('overdose|over dose|nasobrahan|sobra(ng)? (ang )?(inom|nainom)|too many|poison|nalason|can\'?t breathe|hirap huminga|allergic reaction|suicid|magpakamatay'))
        return "This may be an emergency. Call 911 or go to the nearest emergency room now. Bring the medicine pack with you. Do not wait for a reply from this chatbot.";

    $found = [];
    foreach (medicines() as $m) {
        foreach ([$m['name'], $m['generic_name']] as $n) {
            if ($n !== '' && mb_strpos($t, mb_strtolower($n)) !== false) { $found[$m['id']] = $m; break; }
        }
    }
    // Questions that need a professional
    if ($has('buntis|pregnan|breastfeed|nagpapasuso|baby|sanggol|\bbata\b|child|\bkid|dosage|\bdose\b|how many|how much (should|can) |ilang|gaano karami|together|sabay|interaction|can i take|pwede ba(ng)? (ako|inumin)|safe ba|is it safe'))
        return "That depends on your age, weight, health condition and other medicines, so I can't decide it for you. $ask Always read the medicine label.";
    if ($has('what (medicine|should|can i take|drug)|anong? (gamot|iinumin|dapat)|recommend|gamot (sa|para)|medicine for|i have|i feel|masakit|may (sakit|lagnat|ubo|sipon)|diagnos|prescri|reseta mo'))
        return "I can't diagnose illnesses or recommend which medicine to take. $ask If symptoms are severe or getting worse, seek medical care right away.";

    $price = $has('price|how much|cost|magkano|presyo');
    $avail = $has('avail|in stock|stock|meron|mayroon|do you have|may .* ba');
    $full  = $has('tell me about');
    $uses  = !$full && $has('used? for|uses|what is|para sa|\bano ang|purpose|gamit');
    $how   = $has('how (do|to|should)|proper|paano|take it|inumin|instruction');
    $side  = $has('side effect|epekto|reaction|adverse');
    $any   = $price || $avail || $uses || $how || $side;

    if (!$found && $any && isset($_SESSION['last_med'])) {
        // Follow-up such as "how much is it?"
        if ($has('\b(it|this|that|ito|iyan|yan|nito|niyan)\b'))
            foreach (medicines() as $m) if ($m['id'] == $_SESSION['last_med']) $found[$m['id']] = $m;
    }
    if (!$found) {
        if ($has('^ *(hi|hello|hey|good (morning|afternoon|evening)|kumusta)\b')) return 'Hello! Which medicine would you like to know about?';
        if ($has('thank|salamat')) return "You're welcome. Stay healthy!";
        return "I couldn't find that medicine in our list. Please type the medicine name (for example: Paracetamol), or ask our pharmacist.";
    }

    $out = [];
    foreach (array_slice($found, 0, 3, true) as $m) {
        $_SESSION['last_med'] = $m['id'];
        $all = !$any;
        if ($full) { $how = true; $side = true; }
        $lines = [$m['name'].' ('.$m['form'].')'];
        if ($uses || $all || $full) $lines[] = 'Used for: '.($m['uses_info'] ?: 'No information yet. Please ask the pharmacist.');
        if ($how)          $lines[] = 'Proper use: '.($m['usage_info'] ?: 'Follow the label or ask the pharmacist.');
        if ($side)         $lines[] = 'Possible side effects: '.($m['side_effects'] ?: 'No information yet. Please ask the pharmacist.');
        if ($price || $all || $full) $lines[] = 'Price: '.peso($m['price']);
        if ($avail || $all || $full) $lines[] = $m['stock'] > 0 ? 'Availability: In stock.' : 'Availability: Currently out of stock.';
        if ($m['rx_required']) $lines[] = "Note: This medicine needs a doctor's prescription.";
        $out[] = implode("\n", $lines);
    }
    return implode("\n\n", $out)."\n\nThis is general information only. If you are unsure, consult a pharmacist or doctor.";
}
