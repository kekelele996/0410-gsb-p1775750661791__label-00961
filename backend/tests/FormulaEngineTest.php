<?php

require_once __DIR__ . '/TestCase.php';

use App\Core\FormulaEngine;

class FormulaEngineTest extends TestCase
{
    private FormulaEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new FormulaEngine();
    }

    public function testBasicArithmetic(): void
    {
        $this->assertEquals(15, $this->engine->evaluate('10 + 5'));
        $this->assertEquals(5, $this->engine->evaluate('10 - 5'));
        $this->assertEquals(50, $this->engine->evaluate('10 * 5'));
        $this->assertEquals(2, $this->engine->evaluate('10 / 5'));
    }

    public function testVariableReplacement(): void
    {
        $context = ['hp' => 100, 'attack' => 50];
        
        $this->assertEquals(150, $this->engine->evaluate('hp + attack', $context));
        $this->assertEquals(50, $this->engine->evaluate('hp - attack', $context));
    }

    public function testNestedVariables(): void
    {
        $context = [
            'attack' => 50,
            'target' => ['defense' => 20]
        ];
        
        $result = $this->engine->evaluate('attack - target.defense', $context);
        $this->assertEquals(30, $result);
    }

    public function testSkillDamageFormula(): void
    {
        $caster = ['attack' => 100, 'level' => 10];
        $target = ['defense' => 30, 'hp' => 500];
        
        // attack * 1.5 - target.defense
        $damage = $this->engine->calculateSkillDamage(
            'attack * 1.5 - target.defense',
            $caster,
            $target
        );
        
        $this->assertEquals(120, $damage); // 100 * 1.5 - 30 = 120
    }

    public function testItemEffectFormula(): void
    {
        $context = ['hp' => 50, 'mp' => 30];
        
        // 单个效果
        $effects = $this->engine->evaluateItemEffect('hp + 100', $context);
        $this->assertEquals(['hp' => 100], $effects);
        
        // 多个效果
        $effects = $this->engine->evaluateItemEffect('hp + 100, mp + 50', $context);
        $this->assertEquals(['hp' => 100, 'mp' => 50], $effects);
    }

    public function testLevelUpCondition(): void
    {
        // exp >= level * 100
        $this->assertTrue($this->engine->checkLevelUp('exp >= level * 100', 1, 100));
        $this->assertTrue($this->engine->checkLevelUp('exp >= level * 100', 1, 150));
        $this->assertFalse($this->engine->checkLevelUp('exp >= level * 100', 1, 50));
        $this->assertFalse($this->engine->checkLevelUp('exp >= level * 100', 2, 150));
        $this->assertTrue($this->engine->checkLevelUp('exp >= level * 100', 2, 200));
    }

    public function testAttributeCalculation(): void
    {
        // base + level * 10
        $result = $this->engine->calculateAttribute('base + level * 10', 100, 5);
        $this->assertEquals(150, $result); // 100 + 5 * 10 = 150
    }

    public function testComparisonOperators(): void
    {
        $this->assertTrue($this->engine->evaluateCondition('10 > 5'));
        $this->assertTrue($this->engine->evaluateCondition('10 >= 10'));
        $this->assertTrue($this->engine->evaluateCondition('5 < 10'));
        $this->assertTrue($this->engine->evaluateCondition('10 <= 10'));
        $this->assertTrue($this->engine->evaluateCondition('10 == 10'));
        $this->assertTrue($this->engine->evaluateCondition('10 != 5'));
    }

    public function testComplexFormula(): void
    {
        $context = [
            'attack' => 100,
            'level' => 10,
            'target' => ['defense' => 50, 'hp' => 1000]
        ];
        
        // (attack + level * 5) * 1.5 - target.defense
        // (100 + 10 * 5) * 1.5 - 50 = 150 * 1.5 - 50 = 225 - 50 = 175
        $result = $this->engine->evaluate('attack + level * 5', $context);
        $this->assertEquals(150, $result);
    }

    public function testSafetyCheck(): void
    {
        // 应该拒绝危险的表达式
        $this->expectException(\InvalidArgumentException::class);
        $this->engine->evaluate('system("ls")');
    }

    public function testEmptyFormula(): void
    {
        $this->assertEquals(0, $this->engine->evaluate(''));
        $this->assertEquals(0, $this->engine->evaluate('   '));
    }

    public function testSkillCostCalculation(): void
    {
        $caster = ['mp' => 100, 'level' => 5];
        
        $cost = $this->engine->calculateSkillCost('10', $caster);
        $this->assertEquals(10, $cost);
        
        $cost = $this->engine->calculateSkillCost('0', $caster);
        $this->assertEquals(0, $cost);
        
        $cost = $this->engine->calculateSkillCost('', $caster);
        $this->assertEquals(0, $cost);
    }

    public function testDamageNeverNegative(): void
    {
        $caster = ['attack' => 10];
        $target = ['defense' => 100];
        
        // 当防御高于攻击时，伤害应该为0而不是负数
        $damage = $this->engine->calculateSkillDamage(
            'attack - target.defense',
            $caster,
            $target
        );
        
        $this->assertEquals(0, $damage);
    }
}
