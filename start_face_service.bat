@echo off
title HighbrowHR Face Verification Microservice
echo ========================================================
echo Starting HighbrowHR Face Verification Microservice...
echo Port: 5050 (http://127.0.0.1:5050)
echo ========================================================
python python_service\face_service.py
pause
