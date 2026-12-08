#include <Wire.h>
#include <LiquidCrystal_I2C.h>

// Konfigurasi LCD
const uint8_t LCD_ADDRESS = 0x27;
const uint8_t I2C_SDA_PIN = 9;
const uint8_t I2C_SCL_PIN = 10;

// Konfigurasi pin servo
const uint8_t SERVO_ORGANIK = 5;
const uint8_t SERVO_ANORGANIK = 6;
const uint8_t SERVO_RESIDU = 16;
const uint8_t SERVO_B3 = 12;

// Konfigurasi channel PWM
const uint8_t CH_ORGANIK = 0;
const uint8_t CH_ANORGANIK = 1;
const uint8_t CH_RESIDU = 2;
const uint8_t CH_B3 = 3;

// Konfigurasi gerakan
const int SUDUT_BUKA = 90;
const int SUDUT_TUTUP = 0;
const int WAKTU_BUKA = 1200;

LiquidCrystal_I2C lcd(LCD_ADDRESS, 16, 2);

bool servoReady[4] = {false, false, false, false};

// Mengatur servo berdasarkan channel PWM
void setServo(uint8_t channel, int sudut) {
  sudut = constrain(sudut, 0, 180);

  uint32_t pulse = map(sudut, 0, 180, 1000, 2000);
  uint32_t duty = (pulse * 16383UL) / 20000UL;

  ledcWriteChannel(channel, duty);
}

// Inisialisasi servo
void initServo(uint8_t pin, uint8_t channel) {
  servoReady[channel] =
  ledcAttachChannel(pin, 50, 14, channel);

  Serial.print("GPIO ");
  Serial.print(pin);
  Serial.print(" Channel ");
  Serial.print(channel);
  Serial.print(": ");

  if (servoReady[channel]) {
    Serial.println("OK");
    setServo(channel, SUDUT_TUTUP);
  } else {
    Serial.println("GAGAL");
  }
}

void showCategory(const char *category, uint8_t channel) {
  if (!servoReady[channel]) {
    Serial.println("ERROR:SERVO_NOT_READY");
    return;
  }

  // Hanya servo kategori terkait yang bergerak
  setServo(channel, SUDUT_BUKA);

  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("Sampah:");
  lcd.print(category);

  lcd.setCursor(0, 1);
  lcd.print("Membuka...");

  Serial.print("OK:");
  Serial.println(category);

  Serial.print("Channel aktif: ");
  Serial.println(channel);

  delay(WAKTU_BUKA);

  setServo(channel, SUDUT_TUTUP);

  lcd.setCursor(0, 1);
  lcd.print("Selesai         ");

  Serial.println("Servo ditutup");
}

void handleCategory(String category) {
  category.trim();
  category.toUpperCase();

  if (category == "ORGANIK") {

    showCategory("Organik", CH_ORGANIK);

  } else if (category == "ANORGANIK") {

    showCategory("Anorganik", CH_ANORGANIK);

  } else if (category == "RESIDU") {

    showCategory("Residu", CH_RESIDU);

  } else if (category == "B3") {

    showCategory("B3", CH_B3);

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
  delay(1000);

  // Inisialisasi LCD
  Wire.begin(I2C_SDA_PIN, I2C_SCL_PIN);

  lcd.init();
  lcd.backlight();
  lcd.clear();

  // Inisialisasi PWM secara independen
  initServo(SERVO_ORGANIK, CH_ORGANIK);
  initServo(SERVO_ANORGANIK, CH_ANORGANIK);
  initServo(SERVO_RESIDU, CH_RESIDU);
  initServo(SERVO_B3, CH_B3);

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
