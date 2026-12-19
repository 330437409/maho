# 规格：Page Cache 1.1.0 健壮性补强

> 关联：FR-27、ADR-0026、`docs/API.md`、`docs/ARCHITECTURE.md`

## 范围

1. 设计/主题/UA/预览分区
2. 失效覆盖补齐
3. 动态块声明式元数据与跨页面复用缓存
4. 嵌套动态块处理

不新增数据库表、不新增 Composer 依赖、不修改核心表结构，不改变既有配置路径、表名、缓存类型、CLI 命令、事件和 HTTP 头名称。

## 1. 设计分区

- `Helper_Data::getDesignSignature()` 加载 frontend design area，读取 package + layout/template/skin/default/locale 主题并 hash。
- `Context` 数据包含 `design`，`getDesign()` 可读取；local key/ETag/response context hash 自动包含。
- `Request::getInput()` 识别 `preview`、`___package`、`___skin`、`isAjax`，移除这些参数并分别设置 `preview`/`ajax` 状态；`evaluate()` 返回稳定原因。
- proxy/revalidating 下 `hasDesignUaRules()` 或 `hasBoundedDesignChange()` 为真时返回 `design_variant`；local 不 bypass。
- `StaticCache::save()` 在 UA 规则或日期受限设计变更存在时跳过。

## 2. 失效覆盖

- Review：比较旧/新 status 与 product id，覆盖批准、取消批准、approved 编辑和删除。
- Tag：保存前快照关联商品、提交后与当前商品合并；删除前定向失效并跳过 delete commit 二次全量；tag_relation 保存/删除；顾客移除 tag predispatch。
- Category：新建/删除/移动/关键字段变化追加 `catalog_navigation`；topmenu/navigation block 收集该 tag。
- URL rewrite：新旧 `request_path`/`target_path` 转 `page_cache_path_<md5>`；页面保存写入原始和公共路径 path tag。
- Design/Widget：模型保存/删除全量失效；design exception 配置保存全量失效；category move 监听提交后的 `category_move`。

## 3. 动态块元数据和复用

- `Enterprise_PageCache_Model_Dynamic_Block_Metadata` 解析 `global/page_cache/dynamic_blocks` 和 block data。
- 字段：type、name、dynamic、server_side、cacheable、reuse、ttl、key、key_fields、tags；声明条目默认 dynamic=1，block data 覆盖。
- `Service_Dynamic` token 存储规范化元数据；`getRequestedBlockPayloads()` 返回 block/token/meta。
- `saveBlockCache()`/`loadBlockCache()` 使用 `PC_BLOCK_<hash>`；key 含 store/货币/客户组/税/设计/variant/mode/全局版本，不含 URL；缓存条目带原生 tag。
- `isReuseAllowed()` 拒绝敏感 block 名/type 和 session 状态；缓存 HTML 保存前 `sanitizeHtml()`。
- 动态响应缓存使用 `resolveResponseTtl()` 的最短 TTL；`cacheable` 读取 token meta 或 legacy registry。

## 4. 嵌套动态块

- `renderServerBlocks()` 按最内层标记优先循环，深度上限 `MAX_NESTING_DEPTH=20`；超限或残留标记回退并剥离。
- `page_cache_rendering_server_blocks` registry 在 live block `toHtml()` 期间阻止观察者再次包装/打孔。
- 外层定义缺失时保留经内层渲染的匿名 fallback。

## 验收测试

- `tests/Backend/Unit/PageCache/DesignPartitionTest.php`
- `tests/Backend/Unit/PageCache/InvalidationCoverageTest.php`
- `tests/Backend/Unit/PageCache/DynamicMetadataTest.php`
- 全量 PageCache Pest suite、PHPStan、代码风格与 lint。
