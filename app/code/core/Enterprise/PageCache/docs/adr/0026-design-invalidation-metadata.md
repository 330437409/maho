# ADR-0026：设计分区、失效覆盖和动态块元数据

- 状态：已接受（1.1.0）
- 关联：FR-27、`docs/specs/page-cache-11-robustness.md`

## 背景

1.0.0 的页面缓存按 store/货币/客户组/税/参数/context variant 分区，但主题解析、UA 主题规则、预览参数和设计变更没有进入缓存安全边界。实体失效只覆盖主要实体，review、tag、category 导航、URL rewrite、design 和 widget 仍有遗漏。动态块只有全局 TTL/cacheable 标记，没有声明式元数据、跨页面复用或嵌套标记处理。

## 决策

1. Context 增加解析后的设计签名（package + 主题），加载 frontend design area 以包含设计变更和 UA 规则；local 模式按签名分区。UA 规则或带日期边界的活跃设计变更存在于 proxy/revalidating 时以 `design_variant` bypass，因为代理 Vary 不包含 UA 且日期边界可能让代理保留过期设计。永久设计变更不触发日期变体 bypass。静态导出在同样风险下跳过。
2. 预览参数（`preview`、`___package`、`___skin`）移出允许参数并按 `preview` bypass；`isAjax` 参数按 `ajax` bypass。
3. 补齐失效覆盖：review 审批状态和删除、tag 保存/删除及 tag_relation、category 可见性/菜单/新建/删除/移动（`catalog_navigation`）、URL rewrite 的新旧 request_path/target_path path tag、design/design exception、widget instance。页面响应同时写入原始路径和公共路径 path tag。
4. 动态块元数据由 `global/page_cache/dynamic_blocks` 声明并由 block data 覆盖，字段为 type/name/dynamic/server_side/cacheable/reuse/ttl/key/key_fields/tags。token 携带规范化元数据；block 级缓存 `PC_BLOCK_<hash>` 不包含页面 URL，按 store/货币/客户组/税/设计/variant/mode/全局版本分区，打原生 tag 并受 tag/全局版本失效。
5. 复用安全边界：cart/checkout/wishlist/customer/compare/session 等敏感 block 名/type 和有 session cookie/`Set-Cookie` 的请求不复用；缓存 HTML 保存前清洗 form key/SID；动态响应 TTL 取全局动态 TTL 与 block TTL 最小值。
6. 嵌套 `PC_DYNAMIC_SERVER` 标记最内层优先渲染，深度上限 20，超限或定义缺失回退匿名 HTML 并剥离标记；live block 渲染设置 guard 防止观察者重复包装。

## 后果

- 更多请求在 proxy/revalidating 下因设计风险 bypass，但不会向不同 UA 或日期边界代理错误页面；local 仍可按设计签名命中。
- 更多失效是精确的 product/category tag；大范围 tag/关系异常仍回退全量失效。
- 动态块跨页面复用必须显式 opt-in 并提供稳定 key/tag；默认行为不变，敏感内容安全禁用。
- 新增元数据解析模型和 `PC_BLOCK_` key，无新表、无新 Composer 依赖、不修改核心表结构。
