<?php

namespace Database\Seeders;

use App\Models\QuizOption;
use App\Models\QuizStep;
use Illuminate\Database\Seeder;

/** Hero quiz steps, copied from the stagit.ie package finder (the final contact step is built into the form). */
class QuizSeeder extends Seeder
{
    public function run(): void
    {
        $places = ['Carrick on Shannon', 'Kilkenny', 'Galway', 'Dublin', 'Cork', 'Belfast', 'Limerick', 'Athlone', 'Carlingford', 'Killarney', 'Kinsale', 'Sligo', 'Westport', 'Waterford', 'Wexford', 'Mullingar', 'Letterkenny', 'Enniskillen', 'Birmingham', 'Bristol', 'Edinburgh', 'Liverpool', 'Newcastle', 'Barcelona', 'Benidorm', 'Prague', 'Riga', 'Budapest', 'Krakow', 'Other'];
        $steps = [
            ['group_size', 'How many people are going?', 'tiles', [['5-10', '👥'], ['10-15', '👥'], ['15+', '👥']]],
            ['nights', 'How many nights?', 'tiles', [['1', '🌙'], ['2', '🌙'], ['3', '🌙']]],
            ['accommodation', 'What type of accommodation?', 'tiles', [['B&B', '🏠'], ['Hotel', '🏨'], ['Guesthouse', '🏡']]],
            ['activity_type', 'What type of activities?', 'tiles', [['Driving', '🚗'], ['Guns', '🎯'], ['Sports', '🎾'], ['None', '🚫']]],
            ['destination', 'Where do you want to go?', 'dropdown', array_map(fn ($p) => [$p, null], $places)],
        ];

        foreach ($steps as $i => [$key, $question, $type, $options]) {
            $step = QuizStep::updateOrCreate(['key' => $key], ['question' => $question, 'type' => $type, 'sort' => $i, 'is_active' => true]);
            if ($step->options()->exists()) {
                continue;
            }
            foreach ($options as $j => [$label, $icon]) {
                QuizOption::create(['quiz_step_id' => $step->id, 'label' => (string) $label, 'icon' => $icon, 'sort' => $j]);
            }
        }
    }
}
