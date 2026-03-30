<?php

namespace App\Service;

class SentimentService
{
    private string $strategy;

    // ✅ Добавьте значение по умолчанию: = 'random'
    public function __construct(string $strategy = 'random')
    {
        $this->strategy = $strategy;
    }

    public function calculateRating(string $text): float
    {
        if ($this->strategy === 'compound') {
            $score = $this->mockSentimentAnalysis($text);
            return round(1.0 + (($score + 1) * 2), 1);
        }

        // Случайный рейтинг 1.0 - 5.0
        return round((float) mt_rand(10, 50) / 10, 1);
    }

    private function mockSentimentAnalysis(string $text): float
    {
        $positive = ['good', 'great', 'love', 'awesome'];
        $negative = ['bad', 'hate', 'boring'];
        $score = 0;
        foreach($positive as $w) if(stripos($text, $w) !== false) $score += 0.2;
        foreach($negative as $w) if(stripos($text, $w) !== false) $score -= 0.2;
        return max(-1, min(1, $score));
    }
}
