<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class LocalizedExcerptTest extends TestCase
{
    public function test_excerpts_preserve_text_without_word_spaces_and_never_split_utf8(): void
    {
        $this->assertSame('日本語には空白がなく ...', the_excerpt('日本語には空白がなくても内容を表示します', 10));
        $this->assertSame('One two ...', the_excerpt('One two three four', 10));
        $this->assertSame('한국 여행', the_excerpt('한국 여행', 10));
        $this->assertTrue(mb_check_encoding(the_excerpt('Khám phá những cánh rừng xanh', 17), 'UTF-8'));
    }
}
