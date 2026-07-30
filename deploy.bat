@echo off
chcp 65001 >nul
cd /d "%~dp0"

echo ======================================
echo   校园墙项目上传到 GitHub
echo   仓库: https://github.com/fulenimenle/HDFZwebsite4.git
echo ======================================
echo.

REM ----- 检查/配置 git 身份 -----
git config --get user.email >nul 2>&1
if errorlevel 1 (
    echo [准备] 配置 git 身份...
    git config user.name "fulenimenle"
    git config user.email "fulenimenle@users.noreply.github.com"
)

REM ----- 第一次推送需要 init -----
if not exist ".git" (
    echo [1/5] 初始化 git 仓库...
    git init -b main
    if errorlevel 1 goto :err
) else (
    echo [1/5] git 仓库已存在，跳过 init
)

REM ----- 设置远程仓库 -----
git remote get-url origin >nul 2>&1
if errorlevel 1 (
    echo [2/5] 添加远程仓库...
    git remote add origin https://github.com/fulenimenle/HDFZwebsite4.git
) else (
    echo [2/5] 远程仓库已配置：
    git remote get-url origin
)

REM ----- 添加并提交 -----
echo.
echo [3/5] 添加并提交所有文件...
git add .
git commit -m "update: 校园墙项目最新快照" 2>nul
if errorlevel 1 (
    echo      没有新的修改需要提交
)

REM ----- 推送 -----
echo.
echo [4/5] 推送到 main 分支...
git push -u origin main
if errorlevel 1 goto :err

echo.
echo [5/5] 完成！
echo ======================================
echo   ✓ 上传成功
echo   仓库: https://github.com/fulenimenle/HDFZwebsite4
echo ======================================
echo.
pause
exit /b 0

:err
echo.
echo ======================================
echo   ✗ 推送失败！
echo ======================================
echo.
echo 常见原因及解决:
echo.
echo 1. 远程仓库已存在内容（README/License）
echo    解决: 强制覆盖
echo    运行: git push -u origin main --force
echo.
echo 2. 首次推送需登录 GitHub
echo    解决: 用 Personal Access Token
echo    a) 打开 https://github.com/settings/tokens
echo    b) 生成新 token (勾选 repo 权限)
echo    c) 推送时用户名输: fulinimenle
echo       密码处粘贴: ghp_xxxxxxxxxxxx
echo.
echo 3. SSH key 未配置
echo    解决: ssh-keygen -t ed25519 然后把 .pub 加到 GitHub
echo.
pause
exit /b 1
