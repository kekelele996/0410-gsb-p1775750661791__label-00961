<?php

namespace App\Core;

use App\Repositories\PageTemplateRepository;

/**
 * 页面模板渲染引擎
 * 读取页面模板并替换变量，生成最终显示内容
 */
class TemplateEngine
{
    private PageTemplateRepository $templateRepo;
    private array $templateCache = [];

    public function __construct()
    {
        $this->templateRepo = new PageTemplateRepository();
    }

    /**
     * 根据模板代码渲染页面
     * 
     * @param string $code 模板代码
     * @param array $variables 变量数据
     * @return string 渲染后的内容
     */
    public function render(string $code, array $variables = []): string
    {
        $template = $this->getTemplate($code);
        
        if (!$template) {
            return "模板 [{$code}] 不存在";
        }
        
        return $this->renderContent($template['content'], $variables);
    }

    /**
     * 渲染模板内容
     * 
     * @param string $content 模板内容
     * @param array $variables 变量数据
     * @return string 渲染后的内容
     */
    public function renderContent(string $content, array $variables = []): string
    {
        // 替换 {{variable}} 格式的变量
        $result = preg_replace_callback('/\{\{(\w+)\}\}/', function($matches) use ($variables) {
            $key = $matches[1];
            return $variables[$key] ?? '';
        }, $content);
        
        // 替换 {{variable.property}} 格式的嵌套变量
        $result = preg_replace_callback('/\{\{(\w+)\.(\w+)\}\}/', function($matches) use ($variables) {
            $obj = $matches[1];
            $prop = $matches[2];
            if (isset($variables[$obj]) && is_array($variables[$obj])) {
                return $variables[$obj][$prop] ?? '';
            }
            return '';
        }, $result);
        
        // 处理条件块 {{#if condition}}...{{/if}}
        $result = $this->processConditionals($result, $variables);
        
        // 处理循环块 {{#each items}}...{{/each}}
        $result = $this->processLoops($result, $variables);
        
        return $result;
    }

    /**
     * 获取模板
     */
    public function getTemplate(string $code): ?array
    {
        if (!isset($this->templateCache[$code])) {
            $this->templateCache[$code] = $this->templateRepo->findByCode($code);
        }
        return $this->templateCache[$code];
    }

    /**
     * 获取所有可用模板
     */
    public function getAllTemplates(): array
    {
        return $this->templateRepo->all();
    }

    /**
     * 处理条件块
     */
    private function processConditionals(string $content, array $variables): string
    {
        // 简单的 if 条件处理
        $pattern = '/\{\{#if\s+(\w+)\}\}(.*?)\{\{\/if\}\}/s';
        
        return preg_replace_callback($pattern, function($matches) use ($variables) {
            $condition = $matches[1];
            $innerContent = $matches[2];
            
            $value = $variables[$condition] ?? false;
            
            if ($value) {
                return $this->renderContent($innerContent, $variables);
            }
            return '';
        }, $content);
    }

    /**
     * 处理循环块
     */
    private function processLoops(string $content, array $variables): string
    {
        // 简单的 each 循环处理
        $pattern = '/\{\{#each\s+(\w+)\}\}(.*?)\{\{\/each\}\}/s';
        
        return preg_replace_callback($pattern, function($matches) use ($variables) {
            $arrayName = $matches[1];
            $innerContent = $matches[2];
            
            $items = $variables[$arrayName] ?? [];
            
            if (!is_array($items) || empty($items)) {
                return '';
            }
            
            $result = '';
            foreach ($items as $index => $item) {
                $itemVars = is_array($item) ? $item : ['value' => $item];
                $itemVars['_index'] = $index;
                $itemVars['_number'] = $index + 1;
                $result .= $this->renderContent($innerContent, array_merge($variables, $itemVars));
            }
            
            return $result;
        }, $content);
    }

    /**
     * 渲染游戏主页
     */
    public function renderGameMain(array $gameInfo, array $player, array $map, array $actions): string
    {
        return $this->render('game_main', [
            'game_name' => $gameInfo['name'] ?? '未命名游戏',
            'current_map' => $map['name'] ?? '未知地点',
            'map_description' => $map['description'] ?? '',
            'actions' => $this->formatActions($actions)
        ]);
    }

    /**
     * 渲染玩家状态
     */
    public function renderPlayerStatus(array $player): string
    {
        $attrs = $player['attributes'] ?? [];
        
        return $this->render('player_status', [
            'nickname' => $player['nickname'] ?? $player['username'] ?? '未知',
            'level' => $player['level'] ?? 1,
            'hp' => $attrs['hp'] ?? 0,
            'max_hp' => $attrs['max_hp'] ?? 100,
            'mp' => $attrs['mp'] ?? 0,
            'max_mp' => $attrs['max_mp'] ?? 50,
            'attack' => $attrs['attack'] ?? 0,
            'defense' => $attrs['defense'] ?? 0,
            'exp' => $player['exp'] ?? 0,
            'gold' => $attrs['gold'] ?? 0
        ]);
    }

    /**
     * 渲染背包
     */
    public function renderInventory(array $inventory, array $itemDetails, int $gold): string
    {
        $itemList = '';
        foreach ($inventory as $item) {
            $detail = $itemDetails[$item['item_id']] ?? null;
            if ($detail) {
                $itemList .= "- {$detail['name']} x{$item['quantity']}\n";
            }
        }
        
        return $this->render('inventory', [
            'item_list' => $itemList ?: '背包是空的',
            'gold' => $gold
        ]);
    }

    /**
     * 渲染战斗界面
     */
    public function renderBattle(array $player, array $enemy, array $battleLog, array $skills): string
    {
        $playerAttrs = $player['attributes'] ?? [];
        $enemyAttrs = $enemy['attributes'] ?? [];
        
        $logText = implode("\n", array_slice($battleLog, -5));
        $skillList = '';
        foreach ($skills as $skill) {
            $skillList .= "- {$skill['name']}\n";
        }
        
        return $this->render('battle', [
            'player_name' => $player['nickname'] ?? '玩家',
            'enemy_name' => $enemy['name'] ?? '敌人',
            'player_hp' => $playerAttrs['hp'] ?? 0,
            'player_max_hp' => $playerAttrs['max_hp'] ?? 100,
            'enemy_hp' => $enemyAttrs['hp'] ?? 0,
            'enemy_max_hp' => $enemyAttrs['max_hp'] ?? 100,
            'battle_log' => $logText,
            'skills' => $skillList
        ]);
    }

    /**
     * 格式化操作列表
     */
    private function formatActions(array $actions): string
    {
        $result = '';
        foreach ($actions as $index => $action) {
            $num = $index + 1;
            $result .= "[{$num}] {$action['label']}\n";
        }
        return $result;
    }
}
