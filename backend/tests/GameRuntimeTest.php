<?php

require_once __DIR__ . '/TestCase.php';

use App\Services\GameRuntimeService;
use App\Core\FormulaEngine;
use App\Core\TemplateEngine;

class GameRuntimeTest extends TestCase
{
    public function testFormulaEngineExists(): void
    {
        $engine = new FormulaEngine();
        $this->assertInstanceOf(FormulaEngine::class, $engine);
    }

    public function testTemplateEngineExists(): void
    {
        $engine = new TemplateEngine();
        $this->assertInstanceOf(TemplateEngine::class, $engine);
    }

    public function testGameRuntimeServiceExists(): void
    {
        $service = new GameRuntimeService();
        $this->assertInstanceOf(GameRuntimeService::class, $service);
    }

    public function testTemplateRendering(): void
    {
        $engine = new TemplateEngine();
        
        $content = '欢迎 {{name}}！你的等级是 {{level}}';
        $result = $engine->renderContent($content, [
            'name' => '勇者',
            'level' => 10
        ]);
        
        $this->assertEquals('欢迎 勇者！你的等级是 10', $result);
    }

    public function testTemplateConditional(): void
    {
        $engine = new TemplateEngine();
        
        $content = '{{#if has_item}}你有物品{{/if}}';
        
        $result = $engine->renderContent($content, ['has_item' => true]);
        $this->assertEquals('你有物品', $result);
        
        $result = $engine->renderContent($content, ['has_item' => false]);
        $this->assertEquals('', $result);
    }

    public function testTemplateLoop(): void
    {
        $engine = new TemplateEngine();
        
        $content = '物品列表：{{#each items}}{{name}} {{/each}}';
        $result = $engine->renderContent($content, [
            'items' => [
                ['name' => '剑'],
                ['name' => '盾']
            ]
        ]);
        
        $this->assertStringContainsString('剑', $result);
        $this->assertStringContainsString('盾', $result);
    }

    public function testGetGameInfo(): void
    {
        $service = new GameRuntimeService();
        $info = $service->getGameInfo();
        
        $this->assertIsArray($info);
        $this->assertArrayHasKey('name', $info);
        $this->assertArrayHasKey('level_formula', $info);
    }

    public function testGetAttributeDefs(): void
    {
        $service = new GameRuntimeService();
        $attrs = $service->getAttributeDefs();
        
        $this->assertIsArray($attrs);
        // 应该有默认属性
        $this->assertArrayHasKey('hp', $attrs);
        $this->assertArrayHasKey('attack', $attrs);
    }

    public function testCalculateAttributes(): void
    {
        $service = new GameRuntimeService();
        
        $baseAttrs = [
            'hp' => 100,
            'max_hp' => 100,
            'attack' => 10,
            'defense' => 5
        ];
        
        $calculated = $service->calculateAttributes($baseAttrs, 5);
        
        $this->assertIsArray($calculated);
        // 等级5时，属性应该有所增加（根据公式）
    }
}
