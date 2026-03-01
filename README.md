# CatchTheCatPHP

一个使用ai生成的圈小猫游戏API接口，支持六边形网格布局，多对局管理，以及图片输出功能。

## 功能特性

- 🎮 **六边形网格** - 正确的六边形邻居计算
- 🐱 **智能AI** - 使用BFS算法寻找最短逃生路径
- 📱 **多对局支持** - 通过game_id管理多个游戏
- 🖼️ **图片输出** - 生成游戏棋盘PNG图片
- 🎯 **自定义棋盘** - 支持5-20之间的任意宽度和高度
- 🔢 **索引系统** - 使用0-N的线性索引表示格子位置

## 快速开始

### 环境要求
- PHP 7.0+
- GD扩展
- Session支持

### 接口使用

#### 1. 初始化游戏
```
GET /api.php?action=init&width=11&height=11&walls=6
```

响应示例：
```json
{
  "gameStatus": "playing",
  "width": 11,
  "height": 11,
  "cat": {"index": 60, "x": 5, "y": 5},
  "walls": [...],
  "grid": [...],
  "game_id": "a1b2c3d4e5f6g7h8"
}
```

#### 2. 点击格子
```
GET /api.php?action=click&game_id=xxx&index=25
```

#### 3. 获取状态
```
GET /api.php?action=state&game_id=xxx
```

#### 4. 获取图片
```
GET /api.php?action=image&game_id=xxx
```

#### 5. 重置游戏
```
GET /api.php?action=reset&game_id=xxx
```

## 游戏规则

1. 玩家点击空格放置障碍
2. 猫会自动向边缘移动试图逃脱
3. 如果猫到达边缘，玩家失败
4. 如果猫被完全围住（没有逃生路径），玩家胜利

## 坐标系统

- **线性索引**：`index = y * width + x`
- **坐标范围**：x: 0-(width-1), y: 0-(height-1)
- **最大索引**：`width * height - 1`

## 游戏状态

| gameStatus | 说明 |
|------------|------|
| playing | 游戏进行中 |
| win | 玩家获胜，猫被围住 |
| lose | 猫逃脱，玩家失败 |
| error_nogame | 缺少game_id或游戏不存在 |
| error_invalid | 无效坐标 |
| error_cat | 不能点击猫的位置 |
| error_wall | 该位置已有障碍 |
| error_gameover | 游戏已结束 |

## 示例

### 创建15x10的游戏
```
/api.php?action=init&width=15&height=10&walls=10
```

### 点击索引为45的格子
```
/api.php?action=click&game_id=xxx&index=45
```

## 技术实现

- **AI算法**：广度优先搜索(BFS)寻找最短路径
- **图片生成**：GD库绘制六边形网格
- **数据存储**：Session管理游戏状态
- **错误处理**：统一的gameStatus错误码

## 项目结构

```
├── api.php          # 主API文件
├── README.md        # 项目说明
└── dist/            # 原始JS游戏文件
    ├── catch-the-cat.js
    ├── index.html
    └── phaser.min.js
```

## 注意事项

- 棋盘大小建议在5-20之间，过大可能影响性能
- 初始障碍数量建议为 `(width + height) * 2`
- 游戏状态通过Session存储，服务器重启会丢失


