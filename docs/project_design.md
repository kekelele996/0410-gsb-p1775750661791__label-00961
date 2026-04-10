# WAP纯文字游戏开发平台 - 项目设计文档

## 1. 系统架构

```mermaid
flowchart TD
    subgraph Frontend["前端 (Vue3 + Element Plus)"]
        A[管理后台 SPA]
        A --> A1[基本信息模块]
        A --> A2[玩家管理模块]
        A --> A3[属性定义模块]
        A --> A4[装备类别模块]
        A --> A5[技能定义模块]
        A --> A6[任务管理模块]
        A --> A7[地图设计模块]
        A --> A8[页面模板模块]
        A --> A9[物品设计模块]
        A --> A10[NPC设计模块]
    end

    subgraph Backend["后端 (PHP8 + MySQL)"]
        B[API Gateway]
        B --> C[Controller Layer]
        C --> D[Service Layer]
        D --> E[Repository Layer]
        E --> F[(MySQL Database)]
    end

    A --> B
```

## 2. ER图

```mermaid
erDiagram
    GAME_INFO {
        int id PK
        varchar name
        text description
        varchar level_formula
        text settings_json
        datetime created_at
        datetime updated_at
    }

    PLAYER {
        int id PK
        varchar username
        varchar nickname
        text attributes_json
        text inventory_json
        int current_map_id FK
        datetime created_at
        datetime updated_at
    }

    ATTRIBUTE_DEF {
        int id PK
        varchar code
        varchar name
        varchar default_value
        varchar formula
        int sort_order
        tinyint status
    }

    EQUIPMENT_CATEGORY {
        int id PK
        varchar name
        varchar type
        text allowed_slots
        int sort_order
    }

    SKILL {
        int id PK
        varchar name
        varchar code
        text description
        varchar damage_target
        varchar cost_target
        varchar damage_formula
        varchar cost_formula
        text effects_json
        tinyint status
    }

    SKILL_DEFAULT {
        int id PK
        varchar damage_target
        varchar cost_target
        varchar damage_formula
        varchar cost_formula
    }

    QUEST {
        int id PK
        varchar name
        text description
        varchar type
        text conditions_json
        text rewards_json
        int sort_order
        tinyint status
    }

    MAP {
        int id PK
        int parent_id FK
        varchar name
        text description
        text events_json
        text npcs_json
        int sort_order
        tinyint status
    }

    PAGE_TEMPLATE {
        int id PK
        varchar code
        varchar name
        text content
        text variables_json
        tinyint is_system
        tinyint status
    }

    ITEM {
        int id PK
        int category_id FK
        varchar name
        varchar code
        text description
        varchar effect_formula
        text attributes_json
        int price
        tinyint stackable
        tinyint status
    }

    ITEM_CATEGORY {
        int id PK
        varchar name
        varchar type
        int sort_order
    }

    NPC {
        int id PK
        varchar name
        varchar type
        text description
        text attributes_json
        text dialog_json
        text events_json
        int map_id FK
        tinyint status
    }

    PUBLIC_EVENT {
        int id PK
        varchar name
        varchar trigger_type
        text conditions_json
        text actions_json
        tinyint status
    }

    PLAYER ||--o{ MAP : "current_location"
    MAP ||--o{ MAP : "parent_child"
    MAP ||--o{ NPC : "contains"
    ITEM }o--|| ITEM_CATEGORY : "belongs_to"
    QUEST ||--o{ PUBLIC_EVENT : "triggers"
    NPC ||--o{ PUBLIC_EVENT : "triggers"
```

## 3. 接口清单

### GameInfoController
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/game-info | 获取游戏基本信息 |
| PUT | /api/game-info | 更新游戏基本信息 |

### PlayerController
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/players | 获取玩家列表 |
| GET | /api/players/{id} | 获取玩家详情 |
| PUT | /api/players/{id} | 更新玩家信息 |
| POST | /api/players/{id}/gift | 赠送物品给玩家 |
| DELETE | /api/players/{id} | 删除玩家 |

### AttributeController
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/attributes | 获取属性列表 |
| POST | /api/attributes | 创建属性 |
| PUT | /api/attributes/{id} | 更新属性 |
| DELETE | /api/attributes/{id} | 删除属性 |

### EquipmentCategoryController
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/equipment-categories | 获取装备类别列表 |
| POST | /api/equipment-categories | 创建装备类别 |
| PUT | /api/equipment-categories/{id} | 更新装备类别 |
| DELETE | /api/equipment-categories/{id} | 删除装备类别 |

### SkillController
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/skills | 获取技能列表 |
| POST | /api/skills | 创建技能 |
| PUT | /api/skills/{id} | 更新技能 |
| DELETE | /api/skills/{id} | 删除技能 |
| GET | /api/skill-defaults | 获取技能默认值 |
| PUT | /api/skill-defaults | 更新技能默认值 |

### QuestController
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/quests | 获取任务列表 |
| POST | /api/quests | 创建任务 |
| PUT | /api/quests/{id} | 更新任务 |
| DELETE | /api/quests/{id} | 删除任务 |

### MapController
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/maps | 获取地图列表(树形) |
| POST | /api/maps | 创建地图 |
| PUT | /api/maps/{id} | 更新地图 |
| DELETE | /api/maps/{id} | 删除地图 |

### PageTemplateController
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/page-templates | 获取页面模板列表 |
| POST | /api/page-templates | 创建页面模板 |
| PUT | /api/page-templates/{id} | 更新页面模板 |
| DELETE | /api/page-templates/{id} | 删除页面模板 |

### ItemController
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/items | 获取物品列表 |
| POST | /api/items | 创建物品 |
| PUT | /api/items/{id} | 更新物品 |
| DELETE | /api/items/{id} | 删除物品 |
| GET | /api/item-categories | 获取物品分类 |
| POST | /api/item-categories | 创建物品分类 |

### NpcController
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/npcs | 获取NPC列表 |
| POST | /api/npcs | 创建NPC |
| PUT | /api/npcs/{id} | 更新NPC |
| DELETE | /api/npcs/{id} | 删除NPC |

## 4. UI/UX 规范

### 色彩系统
- 主色调: #409EFF (Element Plus 默认蓝)
- 成功色: #67C23A
- 警告色: #E6A23C
- 危险色: #F56C6C
- 信息色: #909399
- 背景色: #F5F7FA
- 卡片背景: #FFFFFF
- 边框色: #EBEEF5

### 字体规范
- 主字体: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial
- 标题字号: 20px / 18px / 16px
- 正文字号: 14px
- 辅助字号: 12px

### 间距规范
- 页面边距: 24px
- 卡片间距: 16px
- 元素间距: 8px / 12px / 16px

### 圆角规范
- 卡片圆角: 8px
- 按钮圆角: 4px
- 输入框圆角: 4px

### 阴影规范
- 卡片阴影: 0 2px 12px 0 rgba(0, 0, 0, 0.1)
