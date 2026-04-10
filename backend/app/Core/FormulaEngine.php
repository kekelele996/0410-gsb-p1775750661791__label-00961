<?php

namespace App\Core;

/**
 * 公式解析引擎
 * 支持解析和执行游戏中的各种公式：
 * - 升级公式: exp >= level * 100
 * - 技能伤害公式: attack * 1.5 - target.defense
 * - 物品效果公式: hp + 100, mp + 50
 * - 属性计算公式: base + level * 10
 */
class FormulaEngine
{
    /**
     * 安全的数学运算符
     */
    private const ALLOWED_OPERATORS = ['+', '-', '*', '/', '%', '(', ')', '.', '>=', '<=', '>', '<', '==', '!=', '&&', '||'];
    
    /**
     * 安全的数学函数
     */
    private const ALLOWED_FUNCTIONS = ['min', 'max', 'floor', 'ceil', 'round', 'abs', 'pow', 'sqrt'];

    /**
     * 执行公式计算
     * 
     * @param string $formula 公式字符串
     * @param array $context 上下文变量 ['hp' => 100, 'attack' => 50, 'target' => ['defense' => 20]]
     * @return mixed 计算结果
     */
    public function evaluate(string $formula, array $context = []): mixed
    {
        if (empty(trim($formula))) {
            return 0;
        }

        // 替换变量
        $expression = $this->replaceVariables($formula, $context);
        
        // 验证表达式安全性
        if (!$this->isExpressionSafe($expression)) {
            throw new \InvalidArgumentException("Unsafe formula: {$formula}");
        }

        // 执行计算
        try {
            $result = $this->safeEval($expression);
            return $result;
        } catch (\Throwable $e) {
            throw new \RuntimeException("Formula evaluation failed: {$formula} - " . $e->getMessage());
        }
    }

    /**
     * 执行条件公式（返回布尔值）
     * 
     * @param string $formula 条件公式
     * @param array $context 上下文变量
     * @return bool
     */
    public function evaluateCondition(string $formula, array $context = []): bool
    {
        $result = $this->evaluate($formula, $context);
        return (bool) $result;
    }

    /**
     * 执行物品效果公式
     * 返回属性变化数组
     * 
     * @param string $formula 效果公式 如 "hp + 100" 或 "hp + 100, mp + 50"
     * @param array $context 当前属性
     * @return array 属性变化 ['hp' => 100, 'mp' => 50]
     */
    public function evaluateItemEffect(string $formula, array $context = []): array
    {
        $effects = [];
        
        // 支持多个效果用逗号分隔
        $parts = array_map('trim', explode(',', $formula));
        
        foreach ($parts as $part) {
            if (empty($part)) continue;
            
            // 解析 "attribute + value" 或 "attribute - value" 格式
            if (preg_match('/^(\w+)\s*([+\-])\s*(.+)$/', $part, $matches)) {
                $attribute = $matches[1];
                $operator = $matches[2];
                $valueExpr = $matches[3];
                
                $value = $this->evaluate($valueExpr, $context);
                
                if ($operator === '-') {
                    $value = -$value;
                }
                
                $effects[$attribute] = (int) $value;
            }
            // 解析 "attribute * multiplier" 格式（百分比增益）
            elseif (preg_match('/^(\w+)\s*\*\s*(.+)$/', $part, $matches)) {
                $attribute = $matches[1];
                $multiplier = $this->evaluate($matches[2], $context);
                $currentValue = $context[$attribute] ?? 0;
                $effects[$attribute] = (int) ($currentValue * $multiplier - $currentValue);
            }
        }
        
        return $effects;
    }


    /**
     * 计算技能伤害
     * 
     * @param string $formula 伤害公式
     * @param array $caster 施法者属性
     * @param array $target 目标属性
     * @return int 伤害值
     */
    public function calculateSkillDamage(string $formula, array $caster, array $target): int
    {
        $context = array_merge($caster, ['target' => $target]);
        $damage = $this->evaluate($formula, $context);
        return max(0, (int) $damage); // 伤害不能为负
    }

    /**
     * 计算技能消耗
     * 
     * @param string $formula 消耗公式
     * @param array $caster 施法者属性
     * @return int 消耗值
     */
    public function calculateSkillCost(string $formula, array $caster): int
    {
        if (empty(trim($formula)) || $formula === '0') {
            return 0;
        }
        $cost = $this->evaluate($formula, $caster);
        return max(0, (int) $cost);
    }

    /**
     * 检查升级条件
     * 
     * @param string $formula 升级公式 如 "exp >= level * 100"
     * @param int $level 当前等级
     * @param int $exp 当前经验
     * @return bool 是否满足升级条件
     */
    public function checkLevelUp(string $formula, int $level, int $exp): bool
    {
        return $this->evaluateCondition($formula, [
            'level' => $level,
            'exp' => $exp
        ]);
    }

    /**
     * 计算属性值
     * 
     * @param string $formula 属性公式 如 "base + level * 10"
     * @param int $base 基础值
     * @param int $level 等级
     * @param array $extraContext 额外上下文
     * @return int 计算后的属性值
     */
    public function calculateAttribute(string $formula, int $base, int $level, array $extraContext = []): int
    {
        if (empty(trim($formula))) {
            return $base;
        }
        
        $context = array_merge([
            'base' => $base,
            'level' => $level
        ], $extraContext);
        
        return (int) $this->evaluate($formula, $context);
    }

    /**
     * 替换公式中的变量
     * 先收集所有变量，按路径长度降序排序后再替换，避免部分匹配问题
     */
    private function replaceVariables(string $formula, array $context, string $prefix = ''): string
    {
        // 收集所有变量
        $variables = $this->collectVariables($context, $prefix);
        
        // 按变量名长度降序排序（先替换更长的路径，如 target.defense 先于 defense）
        uksort($variables, function($a, $b) {
            return strlen($b) - strlen($a);
        });
        
        // 替换变量
        foreach ($variables as $varName => $value) {
            $formula = preg_replace('/\b' . preg_quote($varName, '/') . '\b/', (string) $value, $formula);
        }
        
        // 处理未匹配的 target.xxx 变量，替换为 0
        $formula = preg_replace('/\btarget\.\w+\b/', '0', $formula);
        
        // 处理其他未匹配的变量名（排除允许的函数名），替换为 0
        $allowedFunctions = implode('|', self::ALLOWED_FUNCTIONS);
        $formula = preg_replace_callback('/\b([a-zA-Z_][a-zA-Z0-9_]*)\b/', function($matches) use ($allowedFunctions) {
            // 如果是允许的函数名，保留
            if (preg_match('/^(' . $allowedFunctions . ')$/i', $matches[1])) {
                return $matches[1];
            }
            // 否则替换为 0
            return '0';
        }, $formula);
        
        return $formula;
    }
    
    /**
     * 递归收集所有变量
     */
    private function collectVariables(array $context, string $prefix = ''): array
    {
        $variables = [];
        
        foreach ($context as $key => $value) {
            $varName = $prefix ? "{$prefix}.{$key}" : $key;
            
            if (is_array($value)) {
                // 递归收集嵌套变量
                $variables = array_merge($variables, $this->collectVariables($value, $varName));
            } else {
                $variables[$varName] = $value;
            }
        }
        
        return $variables;
    }

    /**
     * 验证表达式安全性
     */
    private function isExpressionSafe(string $expression): bool
    {
        // 移除空白字符
        $expr = preg_replace('/\s+/', '', $expression);
        
        // 只允许数字、运算符和允许的函数
        $pattern = '/^[0-9.+\-*\/%()>=<!&|]+$/';
        
        // 检查是否包含函数调用
        foreach (self::ALLOWED_FUNCTIONS as $func) {
            $expr = str_replace($func, '', $expr);
        }
        
        if (!preg_match($pattern, $expr)) {
            // 检查是否还有未替换的变量名（字母）
            if (preg_match('/[a-zA-Z_]/', $expr)) {
                return false;
            }
        }
        
        // 禁止危险模式
        $dangerousPatterns = [
            '/\$/',           // PHP变量
            '/`/',            // 反引号执行
            '/\beval\b/i',    // eval函数
            '/\bexec\b/i',    // exec函数
            '/\bsystem\b/i',  // system函数
            '/\bshell/i',     // shell函数
            '/\bpassthru/i',  // passthru函数
            '/\bpreg_/i',     // preg函数
            '/\bfile/i',      // file函数
            '/\binclude/i',   // include
            '/\brequire/i',   // require
        ];
        
        foreach ($dangerousPatterns as $pattern) {
            if (preg_match($pattern, $expression)) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * 安全执行数学表达式
     */
    private function safeEval(string $expression): mixed
    {
        // 使用简单的表达式解析器而非eval
        return $this->parseExpression($expression);
    }

    /**
     * 解析并计算表达式
     */
    private function parseExpression(string $expr): mixed
    {
        $expr = trim($expr);
        
        // 处理比较运算符
        if (preg_match('/^(.+?)(>=|<=|==|!=|>|<)(.+)$/', $expr, $matches)) {
            $left = $this->parseExpression($matches[1]);
            $op = $matches[2];
            $right = $this->parseExpression($matches[3]);
            
            return match($op) {
                '>=' => $left >= $right,
                '<=' => $left <= $right,
                '==' => $left == $right,
                '!=' => $left != $right,
                '>' => $left > $right,
                '<' => $left < $right,
            };
        }
        
        // 处理逻辑运算符
        if (preg_match('/^(.+?)(&&|\|\|)(.+)$/', $expr, $matches)) {
            $left = $this->parseExpression($matches[1]);
            $op = $matches[2];
            $right = $this->parseExpression($matches[3]);
            
            return match($op) {
                '&&' => $left && $right,
                '||' => $left || $right,
            };
        }
        
        // 处理加减法（最低优先级）
        if (preg_match('/^(.+)([+\-])([^+\-]+)$/', $expr, $matches)) {
            $left = $this->parseExpression($matches[1]);
            $op = $matches[2];
            $right = $this->parseExpression($matches[3]);
            
            return $op === '+' ? $left + $right : $left - $right;
        }
        
        // 处理乘除法
        if (preg_match('/^(.+)([*\/%])([^*\/%]+)$/', $expr, $matches)) {
            $left = $this->parseExpression($matches[1]);
            $op = $matches[2];
            $right = $this->parseExpression($matches[3]);
            
            return match($op) {
                '*' => $left * $right,
                '/' => $right != 0 ? $left / $right : 0,
                '%' => $right != 0 ? $left % $right : 0,
            };
        }
        
        // 处理括号
        if (preg_match('/^\((.+)\)$/', $expr, $matches)) {
            return $this->parseExpression($matches[1]);
        }
        
        // 处理函数
        foreach (self::ALLOWED_FUNCTIONS as $func) {
            if (preg_match('/^' . $func . '\((.+)\)$/i', $expr, $matches)) {
                $args = array_map(fn($a) => $this->parseExpression(trim($a)), explode(',', $matches[1]));
                return match($func) {
                    'min' => min(...$args),
                    'max' => max(...$args),
                    'floor' => floor($args[0]),
                    'ceil' => ceil($args[0]),
                    'round' => round($args[0], $args[1] ?? 0),
                    'abs' => abs($args[0]),
                    'pow' => pow($args[0], $args[1] ?? 2),
                    'sqrt' => sqrt($args[0]),
                };
            }
        }
        
        // 返回数值
        if (is_numeric($expr)) {
            return strpos($expr, '.') !== false ? (float) $expr : (int) $expr;
        }
        
        return 0;
    }
}
