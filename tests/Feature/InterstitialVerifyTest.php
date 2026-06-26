<?php

use App\Models\CaptchaQuestion;
use App\Models\Click;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** Một câu hỏi đang bật với 2 ô đúng (index 0 và 2) → đáp án đúng là "0,2". */
function seedActiveCaptchaQuestion(): CaptchaQuestion
{
    return CaptchaQuestion::create([
        'question' => 'Chọn tất cả các ô có hình tròn',
        'options' => [
            ['text' => 'A', 'correct' => true],
            ['text' => 'B'],
            ['text' => 'C', 'correct' => true],
            ['text' => 'D'],
        ],
        'is_active' => true,
    ]);
}

it('rejects verify when the bound challenge is not answered', function () {
    seedActiveCaptchaQuestion();
    $link = ShortLink::factory()->create(['slug' => 'fraud01', 'status' => 'active']);

    // Đúng luồng client: lấy impression_token mà trang chờ render ra.
    $html = $this->get("/{$link->slug}")->assertOk()->getContent();
    expect(preg_match('/name="impression_token"\s+value="([^"]+)"/', $html, $m))->toBe(1);
    $token = $m[1];

    $this->travel(6)->seconds();

    // Script gian lận: gửi token + turnstile demo, KHÔNG gửi đáp án câu hỏi.
    $this->post("/{$link->slug}/verify", [
        'impression_token' => $token,
        'cf-turnstile-response' => 'demo-pass',
    ])->assertStatus(422)
        ->assertJsonPath('error', 'captcha_failed');

    // Không được ghi nhận bất kỳ click hợp lệ nào.
    expect(Click::count())->toBe(0);
    expect(Click::where('is_valid', true)->count())->toBe(0);
});

it('passes verify and returns redirect_url when the bound challenge is solved', function () {
    seedActiveCaptchaQuestion();
    $link = ShortLink::factory()->create([
        'slug' => 'fraud02',
        'status' => 'active',
        'original_url' => 'https://example.com/destination',
    ]);

    $html = $this->get("/{$link->slug}")->assertOk()->getContent();
    expect(preg_match('/name="impression_token"\s+value="([^"]+)"/', $html, $m))->toBe(1);
    $token = $m[1];

    $this->travel(6)->seconds();

    $this->post("/{$link->slug}/verify", [
        'impression_token' => $token,
        'cf-turnstile-response' => 'demo-pass',
        'captcha_answer' => '0,2', // index của 2 ô đúng
    ])->assertOk()
        ->assertJsonPath('redirect_url', 'https://example.com/destination');

    expect(Click::where('is_valid', true)->count())->toBe(1);
});
