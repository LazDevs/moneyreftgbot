<?php

$token = "8293933741:AAFOlPr0winB1g10z3GGHOuxID15-__on5c"; // <-- Bot tokenni bu yerga qo‘ying
$admin = "7941243680"; // <-- Admin chat ID sini bu yerga qo‘ying (raqam)

define("REF_BONUS", 333); // Referal summasi
define("CHANNEL_USERNAME", "@kanalingiz"); // Obuna bo‘lishi kerak bo‘lgan kanal

$content = file_get_contents("php://input");
$update = json_decode($content, true);

$message = $update["message"] ?? null;
$data = $update["callback_query"] ?? null;

$db_file = "db.json";
$db = file_exists($db_file) ? json_decode(file_get_contents($db_file), true) : [];

function sendMessage($chat_id, $text, $reply_markup = null) {
    global $token;
    $data = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'Markdown',
    ];
    if ($reply_markup) {
        $data['reply_markup'] = json_encode($reply_markup);
    }

    file_get_contents("https://api.telegram.org/bot$token/sendMessage?" . http_build_query($data));
}

function checkSubscription($user_id) {
    global $token;
    $url = "https://api.telegram.org/bot$token/getChatMember?chat_id=" . CHANNEL_USERNAME . "&user_id=$user_id";
    $res = json_decode(file_get_contents($url), true);
    $status = $res["result"]["status"] ?? "";
    return in_array($status, ["member", "administrator", "creator"]);
}

function saveDB($db) {
    global $db_file;
    file_put_contents($db_file, json_encode($db, JSON_PRETTY_PRINT));
}

if ($message) {
    $chat_id = $message["chat"]["id"];
    $user_id = $message["from"]["id"];
    $text = $message["text"];

    if ($text === "/start" || strpos($text, "/start ") === 0) {
        $ref_id = explode(" ", $text)[1] ?? null;

        if (!checkSubscription($user_id)) {
            sendMessage($chat_id, "Botdan foydalanish uchun [{$CHANNEL_USERNAME}](https://t.me/" . ltrim(CHANNEL_USERNAME, '@') . ") kanaliga obuna bo‘ling.");
            exit;
        }

        if (!isset($db["users"][$user_id])) {
            $db["users"][$user_id] = [
                "balance" => 0,
                "ref" => $ref_id,
            ];
            if ($ref_id && is_numeric($ref_id) && $ref_id != $user_id && isset($db["users"][$ref_id])) {
                $db["users"][$ref_id]["balance"] += REF_BONUS;
                sendMessage($ref_id, "Sizga yangi referal qo‘shildi! Balansingizga +" . REF_BONUS . " so‘m.");
            }
            saveDB($db);
        }

        $buttons = [
            "keyboard" => [
                [["text" => "💰 Balans"], ["text" => "🔗 Referal ssilka"]],
                [["text" => "📞 Admin bilan bog‘lanish"]],
            ],
            "resize_keyboard" => true,
        ];

        sendMessage($chat_id,
            "🤖 *Xush kelibsiz!*\n\nSiz bot orqali odam taklif qilib, har bir taklifingiz uchun *" . REF_BONUS . " so‘m* ishlashingiz mumkin.",
            $buttons
        );
    }

    // Balans
    if ($text === "💰 Balans") {
        $bal = $db["users"][$user_id]["balance"] ?? 0;
        sendMessage($chat_id, "💸 Sizning balansingiz: *$bal so‘m*");
    }

    // Referal ssilka
    if ($text === "🔗 Referal ssilka") {
        sendMessage($chat_id, "🔗 Sizning taklif havolangiz:\n\nhttps://t.me/" . BOT_USERNAME . "?start=$user_id");
    }

    // Admin
    if ($text === "📞 Admin bilan bog‘lanish") {
        sendMessage($chat_id, "📬 Admin bilan bog‘lanish: @$admin");
    }
}
?>
