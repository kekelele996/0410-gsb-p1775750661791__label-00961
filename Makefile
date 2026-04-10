# WAP游戏开发平台 - Makefile
# 开发模式命令集

.PHONY: dev dev-stop dev-restart dev-logs dev-test dev-mysql prod prod-stop help

# 默认目标
help:
	@echo "╔══════════════════════════════════════════════════════════════╗"
	@echo "║         WAP游戏开发平台 - 命令帮助                           ║"
	@echo "╚══════════════════════════════════════════════════════════════╝"
	@echo ""
	@echo "开发模式 (后端Docker + 前端本地):"
	@echo "  make dev          - 启动后端Docker服务"
	@echo "  make dev-fe       - 启动管理后台前端"
	@echo "  make dev-game     - 启动游戏运行端前端"
	@echo "  make dev-stop     - 停止后端Docker服务"
	@echo "  make dev-restart  - 重启后端Docker服务"
	@echo "  make dev-logs     - 查看后端日志"
	@echo "  make dev-test     - 运行后端测试"
	@echo "  make dev-init     - 初始化数据库(表结构+示例数据)"
	@echo "  make dev-seed     - 重置示例数据"
	@echo "  make dev-mysql    - 连接MySQL命令行"
	@echo ""
	@echo "生产模式 (全Docker):"
	@echo "  make prod         - 启动生产环境"
	@echo "  make prod-stop    - 停止生产环境"
	@echo ""
	@echo "其他:"
	@echo "  make install      - 安装所有前端依赖"
	@echo "  make clean        - 清理Docker数据"

# ==================== 开发模式 ====================

# 启动后端Docker服务
dev:
	@echo "▶ 启动后端服务 (Docker)..."
	docker-compose -f docker-compose.dev.yml up -d
	@echo ""
	@echo "✓ 后端服务已启动"
	@echo "  API地址: http://localhost:8080"
	@echo "  数据库:  localhost:3306"
	@echo ""
	@echo "现在可以运行:"
	@echo "  make dev-fe   - 启动管理后台 (端口5173)"
	@echo "  make dev-game - 启动游戏运行端 (端口5174)"

# 启动管理后台前端开发服务器
dev-fe:
	@echo "▶ 启动管理后台前端..."
	cd frontend-admin && npm run dev

# 启动游戏运行端前端开发服务器
dev-game:
	@echo "▶ 启动游戏运行端前端..."
	cd frontend-game && npm run dev

# 安装所有前端依赖
install:
	@echo "▶ 安装管理后台前端依赖..."
	cd frontend-admin && npm install
	@echo "▶ 安装游戏运行端前端依赖..."
	cd frontend-game && npm install
	@echo "✓ 所有前端依赖安装完成"

# 停止后端Docker服务
dev-stop:
	@echo "▶ 停止后端服务..."
	docker-compose -f docker-compose.dev.yml down
	@echo "✓ 后端服务已停止"

# 重启后端Docker服务
dev-restart:
	@echo "▶ 重启后端服务..."
	docker-compose -f docker-compose.dev.yml restart
	@echo "✓ 后端服务已重启"

# 查看后端日志
dev-logs:
	docker-compose -f docker-compose.dev.yml logs -f backend

# 运行后端测试
dev-test:
	@echo "▶ 运行后端测试..."
	docker exec -it game-dev-backend php /var/www/html/tests/run.php

# 初始化数据库（创建表结构和示例数据）
dev-init:
	@echo "▶ 初始化数据库..."
	docker exec -it game-dev-backend php /var/www/html/database/init.php
	@echo "✓ 数据库初始化完成"

# 仅重置数据（保留表结构，重新插入示例数据）
dev-seed:
	@echo "▶ 重置示例数据..."
	docker exec -i game-dev-mysql mysql -udomo -p8dZnsYMbizSPzk6c domo < backend/database/init.sql
	@echo "✓ 示例数据重置完成"

# 连接MySQL
dev-mysql:
	docker exec -it game-dev-mysql mysql -udomo -p8dZnsYMbizSPzk6c domo

# ==================== 生产模式 ====================

# 启动生产环境
prod:
	@echo "▶ 启动生产环境..."
	docker-compose up --build -d
	@echo ""
	@echo "✓ 生产环境已启动"
	@echo "  前端: http://localhost:8081"
	@echo "  API:  http://localhost:8080"

# 停止生产环境
prod-stop:
	@echo "▶ 停止生产环境..."
	docker-compose down
	@echo "✓ 生产环境已停止"

# ==================== 清理 ====================

# 清理Docker数据
clean:
	@echo "▶ 清理Docker数据..."
	docker-compose -f docker-compose.dev.yml down -v
	docker-compose down -v
	@echo "✓ 清理完成"
