# Blessing Skin 学生身份注册校验插件

用于 Blessing Skin Server 6.0.2 的注册校验插件。启用后，注册页面会增加学生身份信息，并在注册前进行检查。

## 功能

- 旧校训：默认要求包含“明德厚学笃行致远”八个字。空格、标点和符号不会参与检查。
- 班级编号：填写三位数字，例如七年十班填写 `710`。
- 座位号：填写 1 至 3 位正整数。
- 真实姓名：必填，最多 64 个字符。
- QQ 群公告首字：可选，填写后必须与后台设置一致。

前四项均为必填项，任意一项未填写或不符合要求时，注册不会成功。插件不会保存填写的姓名、班级、座位号和 QQ 群公告答案。

## 安装

1. 从 [GitHub Releases](https://github.com/GoogleEdge/blessing_skin_student_check/releases) 下载插件压缩包。
2. 将压缩包解压到 Blessing Skin 的 `plugins/student-identity-check/` 目录，使 `package.json` 和 `bootstrap.php` 直接位于该目录下。
3. 在管理面板的插件管理页面启用插件，或执行 `php artisan plugin:enable student-identity-check`。

## 配置

启用插件后，打开插件配置页面：

- 根据需要修改旧校训关键字；
- 填写 QQ 群号，用于在注册页面显示；
- 填写 QQ 群公告的第一个字。

插件不会读取 QQ 群公告。公告首字发生变化时，需要在此处手动更新配置。QQ 群公告首字留空时，用户可以不填写第五项；如果用户填写了第五项，则必须与后台配置一致。

## 兼容性

支持 Blessing Skin Server 6.0.2。
