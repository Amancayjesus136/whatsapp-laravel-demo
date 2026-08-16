<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppConversation;
use App\Services\LeagueOfLegendsService;
use Illuminate\Http\Request;
use Twilio\Rest\Client;

class WhatsAppController extends Controller
{
    public function __construct(
        private LeagueOfLegendsService $league
    ) {}

    public function webhook(Request $request)
    {
        $message = trim($request->input('Body', ''));
        $from = $request->input('From');

        /*
        |--------------------------------------------------------------------------
        | Obtener o crear conversación
        |--------------------------------------------------------------------------
        */

        $conversation = WhatsAppConversation::firstOrCreate(
            [
                'phone' => $from,
            ],
            [
                'state' => 'main_menu',
                'champion' => null,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Procesar mensaje
        |--------------------------------------------------------------------------
        */

        $reply = $this->processMessage(
            $message,
            $conversation
        );

        /*
        |--------------------------------------------------------------------------
        | Twilio
        |--------------------------------------------------------------------------
        */

        $twilio = new Client(
            config('services.twilio.sid'),
            config('services.twilio.token')
        );

        $twilio->messages->create(
            $from,
            [
                'from' => config('services.twilio.whatsapp_from'),
                'body' => $reply,
            ]
        );

        return response('OK', 200);
    }

    private function processMessage(
        string $message,
        WhatsAppConversation $conversation
    ): string {

        $messageLower = strtolower(trim($message));

        /*
        |--------------------------------------------------------------------------
        | VOLVER AL MENÚ
        |--------------------------------------------------------------------------
        */

        if (
            in_array(
                $messageLower,
                ['hola', 'hi', 'hello', 'menu', 'menú', 'inicio']
            )
        ) {

            $conversation->update([
                'state' => 'main_menu',
                'champion' => null,
            ]);

            return $this->mainMenu();
        }

        /*
        |--------------------------------------------------------------------------
        | MENÚ PRINCIPAL
        |--------------------------------------------------------------------------
        */

        if ($conversation->state === 'main_menu') {

            if ($messageLower === '1') {

                $conversation->update([
                    'state' => 'waiting_champion',
                ]);

                return
                    "🏆 *LEAGUE OF LEGENDS*\n\n" .
                    "Escribe el nombre del campeón que deseas consultar.\n\n" .
                    "Ejemplos:\n" .
                    "Ahri\n" .
                    "Yasuo\n" .
                    "Jinx\n" .
                    "Lux\n" .
                    "Lee Sin\n\n" .
                    "Escribe *menu* para regresar.";
            }

            return
                "❌ Opción no válida.\n\n" .
                $this->mainMenu();
        }

        /*
        |--------------------------------------------------------------------------
        | ESPERANDO CAMPEÓN
        |--------------------------------------------------------------------------
        */

        if ($conversation->state === 'waiting_champion') {

            $champion = $this->league->findChampion($message);

            if (!$champion) {

                return
                    "❌ No encontré el campeón *{$message}*.\n\n" .
                    "Verifica el nombre e inténtalo nuevamente.\n\n" .
                    "Ejemplos:\n" .
                    "Ahri\n" .
                    "Yasuo\n" .
                    "Jinx\n" .
                    "Lux";
            }

            /*
            | Guardamos el ID real
            */

            $conversation->update([
                'state' => 'champion_menu',
                'champion' => $champion['id'],
            ]);

            return $this->championMenu($champion);
        }

        /*
        |--------------------------------------------------------------------------
        | MENÚ DEL CAMPEÓN
        |--------------------------------------------------------------------------
        */

        if ($conversation->state === 'champion_menu') {

            $champion = $this->league->getChampion(
                $conversation->champion
            );

            if (!$champion) {

                return
                    "❌ No pude obtener la información del campeón.\n\n" .
                    "Escribe *menu* para volver.";
            }

            switch ($messageLower) {

                case '1':
                    return $this->abilities($champion);

                case '2':
                    return $this->passive($champion);

                case '3':
                    return $this->skins($champion);

                case '4':
                    return $this->information($champion);

                case '5':
                    return $this->stats($champion);

                case '6':
                    return $this->tips($champion);

                default:

                    return
                        "❌ Opción no válida.\n\n" .
                        $this->championMenu($champion);
            }
        }

        return $this->mainMenu();
    }

    /*
    |--------------------------------------------------------------------------
    | MENÚ PRINCIPAL
    |--------------------------------------------------------------------------
    */

    private function mainMenu(): string
    {
        return
            "🎮 *LEAGUE OF LEGENDS BOT*\n\n" .

            "¿Qué deseas consultar?\n\n" .

            "1️⃣ Buscar campeón\n\n" .

            "Escribe *1* para comenzar.";
    }

    /*
    |--------------------------------------------------------------------------
    | MENÚ DEL CAMPEÓN
    |--------------------------------------------------------------------------
    */

    private function championMenu(array $champion): string
    {
        $name = $champion['name'];
        $title = $champion['title'];

        return
            "🏆 *{$name}*\n" .
            "{$title}\n\n" .

            "¿Qué deseas consultar?\n\n" .

            "1️⃣ Habilidades\n" .
            "2️⃣ Pasiva\n" .
            "3️⃣ Skins\n" .
            "4️⃣ Información\n" .
            "5️⃣ Estadísticas\n" .
            "6️⃣ Consejos\n\n" .

            "👉 Responde con un número.\n\n" .
            "Escribe *menu* para volver.";
    }

    /*
    |--------------------------------------------------------------------------
    | HABILIDADES
    |--------------------------------------------------------------------------
    */

    private function abilities(array $champion): string
    {
        $text =
            "⚔️ *HABILIDADES DE {$champion['name']}*\n\n";

        /*
        | Pasiva
        */

        $text .=
            "🔹 *PASIVA — {$champion['passive']['name']}*\n" .
            $this->cleanHtml(
                $champion['passive']['description']
            ) .
            "\n\n";

        /*
        | Q W E R
        */

        foreach ($champion['spells'] as $index => $spell) {

            $key = match ($index) {
                0 => 'Q',
                1 => 'W',
                2 => 'E',
                3 => 'R',
                default => '?',
            };

            $text .=
                "🔸 *{$key} — {$spell['name']}*\n" .
                $this->cleanHtml(
                    $spell['description']
                ) .
                "\n\n";
        }

        return $text .
            "Escribe *menu* para volver.";
    }

    /*
    |--------------------------------------------------------------------------
    | PASIVA
    |--------------------------------------------------------------------------
    */

    private function passive(array $champion): string
    {
        return
            "🌀 *PASIVA DE {$champion['name']}*\n\n" .

            "✨ *{$champion['passive']['name']}*\n\n" .

            $this->cleanHtml(
                $champion['passive']['description']
            ) .

            "\n\n" .

            "Escribe *menu* para volver.";
    }

    /*
    |--------------------------------------------------------------------------
    | SKINS
    |--------------------------------------------------------------------------
    */

    private function skins(array $champion): string
    {
        $skins = $champion['skins'] ?? [];

        /*
        | No contamos chromas como skins independientes.
        */

        $baseSkins = collect($skins)
            ->filter(function ($skin) {

                return !isset($skin['parentSkin']);
            });

        $total = $baseSkins->count();

        $text =
            "🎨 *SKINS DE {$champion['name']}*\n\n" .

            "📊 Total: *{$total} skins*\n\n";

        foreach ($baseSkins as $skin) {

            $name = $skin['name'];

            if ($name === 'default') {
                $name = 'Aspecto predeterminado';
            }

            $text .=
                "🎭 {$name}\n";
        }

        return $text .
            "\nEscribe *menu* para volver.";
    }

    /*
    |--------------------------------------------------------------------------
    | INFORMACIÓN
    |--------------------------------------------------------------------------
    */

    private function information(array $champion): string
    {
        $roles = implode(
            ', ',
            $champion['tags'] ?? []
        );

        return
            "📖 *INFORMACIÓN DE {$champion['name']}*\n\n" .

            "🏷️ Título:\n" .
            "{$champion['title']}\n\n" .

            "🎭 Roles:\n" .
            "{$roles}\n\n" .

            "💧 Recurso:\n" .
            "{$champion['partype']}\n\n" .

            "📚 Historia:\n" .
            $champion['lore'] .
            "\n\n" .

            "Escribe *menu* para volver.";
    }

    /*
    |--------------------------------------------------------------------------
    | ESTADÍSTICAS
    |--------------------------------------------------------------------------
    */

    private function stats(array $champion): string
    {
        $stats = $champion['stats'];

        return
            "📊 *ESTADÍSTICAS DE {$champion['name']}*\n\n" .

            "❤️ Vida: {$stats['hp']}\n" .
            "💙 Maná: {$stats['mp']}\n" .
            "⚔️ Daño de ataque: {$stats['attackdamage']}\n" .
            "🛡️ Armadura: {$stats['armor']}\n" .
            "✨ Resistencia mágica: {$stats['spellblock']}\n" .
            "🏃 Velocidad de movimiento: {$stats['movespeed']}\n" .
            "🎯 Alcance: {$stats['attackrange']}\n" .
            "⚡ Velocidad de ataque: {$stats['attackspeed']}\n\n" .

            "Escribe *menu* para volver.";
    }

    /*
    |--------------------------------------------------------------------------
    | CONSEJOS
    |--------------------------------------------------------------------------
    */

    private function tips(array $champion): string
    {
        $text =
            "💡 *CONSEJOS PARA {$champion['name']}*\n\n";

        if (!empty($champion['allytips'])) {

            $text .= "🟢 *PARA JUGAR {$champion['name']}*\n\n";

            foreach ($champion['allytips'] as $tip) {

                $text .=
                    "• {$tip}\n";
            }

            $text .= "\n";
        }

        if (!empty($champion['enemytips'])) {

            $text .= "🔴 *CONTRA {$champion['name']}*\n\n";

            foreach ($champion['enemytips'] as $tip) {

                $text .=
                    "• {$tip}\n";
            }
        }

        return $text .
            "\nEscribe *menu* para volver.";
    }

    /*
    |--------------------------------------------------------------------------
    | LIMPIAR HTML
    |--------------------------------------------------------------------------
    */

    private function cleanHtml(string $text): string
    {
        return html_entity_decode(
            strip_tags($text)
        );
    }
}
