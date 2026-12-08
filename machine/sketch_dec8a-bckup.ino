
#include <Wire.h>
#include <LiquidCrystal_I2C.h>
#include <ESP32Servo.h>

// Konfigurasi LCD
const uint8_t LCD_ADDRESS = 0x27;
const uint8_t I2C_SDA_PIN = 9;
const uint8_t I2C_SCL_PIN = 10;

// Konfigurasi pin servo
const uint8_t SERVO_ORGANIK = 5;
const uint8_t SERVO_ANORGANIK = 6;
const uint8_t SERVO_RESIDU = 15;
const uint8_t SERVO_B3 = 2;

// Konfigurasi gerakan servo
const int SUDUT_BUKA = 90;
const int SUDUT_TUTUP = 0;
const int WAKTU_BUKA = 3000;

LiquidCrystal_I2C lcd(LCD_ADDRESS, 16, 2);

Servo servoOrganik;
Servo servoAnorganik;
Servo servoResidu;
Servo servoB3;

void tutupSemuaServo() {
  servoOrganik.write(SUDUT_TUTUP);
  servoAnorganik.write(SUDUT_TUTUP);
  servoResidu.write(SUDUT_TUTUP);
  servoB3.write(SUDUT_TUTUP);
}

void showCategory(const char *category, Servo &servo) {
  tutupSemuaServo();

  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("Sampah:");
  lcd.print(category);

  lcd.setCursor(0, 1);
  lcd.print("Membuka...");

  servo.write(SUDUT_BUKA);

  Serial.print("OK:");
  Serial.println(category);

  delay(WAKTU_BUKA);

  servo.write(SUDUT_TUTUP);

  lcd.setCursor(0, 1);
  lcd.print("Selesai         ");

  Serial.println("Servo ditutup");
}

void handleCategory(String category) {
  category.trim();
  category.toUpperCase();

  if (category == "ORGANIK") {
    showCategory("Organik", servoOrganik);

  } else if (category == "ANORGANIK") {
    showCategory("Anorganik", servoAnorganik);

  } else if (category == "RESIDU") {
    showCategory("Residu", servoResidu);

  } else if (category == "B3") {
    showCategory("B3", servoB3);

  } else if (category.length() > 0) {
    lcd.clear();
    lcd.setCursor(0, 0);
    lcd.print("Kategori tidak");
    lcd.setCursor(0, 1);
    lcd.print("dikenali");

    Serial.println("ERROR:UNKNOWN_CATEGORY");
  }
}

void setup() {
  Serial.begin(9600);
  Serial.setTimeout(1000);

  // Inisialisasi LCD
  Wire.begin(I2C_SDA_PIN, I2C_SCL_PIN);

  lcd.init();
  lcd.backlight();
  lcd.clear();

  // Inisialisasi 4 servo
  servoOrganik.setPeriodHertz(50);
  servoAnorganik.setPeriodHertz(50);
  servoResidu.setPeriodHertz(50);
  servoB3.setPeriodHertz(50);

  servoOrganik.attach(SERVO_ORGANIK, 500, 2400);
  servoAnorganik.attach(SERVO_ANORGANIK, 500, 2400);
  servoResidu.attach(SERVO_RESIDU, 500, 2400);
  servoB3.attach(SERVO_B3, 500, 2400);

  tutupSemuaServo();

  lcd.setCursor(0, 0);
  lcd.print("EcoScan Sorter");

  lcd.setCursor(0, 1);
  lcd.print("Menunggu scan");

  Serial.println("ESP32 READY");
}

void loop() {
  if (Serial.available() > 0) {
    String category = Serial.readStringUntil('\n');

    Serial.print("Data diterima: ");
    Serial.println(category);

    handleCategory(category);
  }
}
