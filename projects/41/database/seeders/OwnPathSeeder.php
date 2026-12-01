<?php

namespace Database\Seeders;

use App\Models\KeywordRule;
use App\Models\SampleExpense;
use Illuminate\Database\Seeder;

/**
 * OwnPath seed data (PRD "Explicit rules and sample data"): asset keyword map,
 * the seed checklist for each keyword, and the sample expense table.
 * Idempotent: re-running it updates the rules instead of duplicating them.
 */
class OwnPathSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            ['rent', 10, 'Ask landlord about rent-to-own, shared equity, or lease-to-buy options.', ['Ask landlord', 'Request lease terms', 'Compare buyout costs', 'Sign option letter']],
            ['apartment', 10, 'Ask landlord about rent-to-own, shared equity, or lease-to-buy options.', ['Ask landlord', 'Request lease terms', 'Compare buyout costs', 'Sign option letter']],
            ['lease', 10, 'Ask landlord about rent-to-own, shared equity, or lease-to-buy options.', ['Ask landlord', 'Request lease terms', 'Compare buyout costs', 'Sign option letter']],
            ['car', 15, 'Ask dealer about lease-to-buy, buyout, or resale options.', ['Ask dealer', 'Request buyout price', 'Compare resale value', 'Schedule inspection']],
            ['vehicle', 15, 'Ask dealer about lease-to-buy, buyout, or resale options.', ['Ask dealer', 'Request buyout price', 'Compare resale value', 'Schedule inspection']],
            ['software', 20, 'Switch to a one-time license, open-source alternative, or owned tool.', ['Find one-time license', 'Compare open-source alternative', 'Export data', 'Cancel subscription']],
            ['subscription', 20, 'Switch to a one-time license, open-source alternative, or owned tool.', ['Find one-time license', 'Compare open-source alternative', 'Export data', 'Cancel subscription']],
            ['saas', 20, 'Switch to a one-time license, open-source alternative, or owned tool.', ['Find one-time license', 'Compare open-source alternative', 'Export data', 'Cancel subscription']],
            ['streaming', 5, 'Buy one owned media item, library card, or physical copy.', ['Buy one owned item', 'Use library card', 'Download backup copy', 'Cancel recurring service']],
            ['media', 5, 'Buy one owned media item, library card, or physical copy.', ['Buy one owned item', 'Use library card', 'Download backup copy', 'Cancel recurring service']],
            ['music', 5, 'Buy one owned media item, library card, or physical copy.', ['Buy one owned item', 'Use library card', 'Download backup copy', 'Cancel recurring service']],
            ['equipment', 25, 'Buy used equipment or join a tool-sharing group.', ['Find used equipment', 'Join tool-sharing group', 'Compare rental vs purchase', 'Store owned tool']],
            ['tool', 25, 'Buy used equipment or join a tool-sharing group.', ['Find used equipment', 'Join tool-sharing group', 'Compare rental vs purchase', 'Store owned tool']],
            ['rental', 25, 'Buy used equipment or join a tool-sharing group.', ['Find used equipment', 'Join tool-sharing group', 'Compare rental vs purchase', 'Store owned tool']],
            ['default', 10, 'Identify one recurring expense and ask for a buyout, resale, or shared-ownership option.', ['Identify one recurring expense', 'Ask for buyout, resale, or shared-ownership option']],
        ];

        foreach ($rules as [$keyword, $share, $action, $checklist]) {
            KeywordRule::updateOrCreate(
                ['keyword' => $keyword],
                [
                    'equity_share' => $share,
                    'next_action' => $action,
                    'default_actions' => implode('|', $checklist),
                ]
            );
        }

        $samples = [
            ['Rent', 1200, 'rent', 10, 1440, 70, 'Ask landlord about rent-to-own, shared equity, or lease-to-buy options.'],
            ['Car lease', 450, 'car', 15, 810, 75, 'Ask dealer about lease-to-buy, buyout, or resale options.'],
            ['Software subscription', 30, 'software', 20, 720, 80, 'Switch to a one-time license, open-source alternative, or owned tool.'],
            ['Streaming', 15, 'streaming', 5, 90, 65, 'Buy one owned media item, library card, or physical copy.'],
            ['Equipment rental', 120, 'equipment', 25, 360, 85, 'Buy used equipment or join a tool-sharing group.'],
        ];

        foreach ($samples as [$name, $cost, $keyword, $share, $equity, $score, $action]) {
            SampleExpense::updateOrCreate(
                ['expense_name' => $name],
                [
                    'monthly_cost' => $cost,
                    'keyword' => $keyword,
                    'equity_share' => $share,
                    'estimated_equity' => $equity,
                    'ownership_score' => $score,
                    'next_action' => $action,
                ]
            );
        }
    }
}
