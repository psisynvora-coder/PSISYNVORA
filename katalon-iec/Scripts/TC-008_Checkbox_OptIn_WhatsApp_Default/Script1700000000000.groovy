import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/pendaftaran')
WebUI.verifyElementNotChecked(findTestObject('Object Repository/Page_Pendaftaran/checkbox_whatsapp_consent'), 5)
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_nama_lengkap'), 'Siswa OptIn WA')
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_no_whatsapp'), '081277778888')
WebUI.selectOptionByValue(findTestObject('Object Repository/Page_Pendaftaran/select_jenjang_pendidikan'), 'SMA', false)
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_belum_pernah'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_hari_sen_rab_jum'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_waktu_1'))
WebUI.check(findTestObject('Object Repository/Page_Pendaftaran/checkbox_whatsapp_consent'))
WebUI.verifyElementChecked(findTestObject('Object Repository/Page_Pendaftaran/checkbox_whatsapp_consent'), 3)
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/btn_submit_pendaftaran'))
WebUI.delay(1)
WebUI.waitForPageLoad(10)
String uname = 'optin_' + System.currentTimeMillis().toString().takeRight(6)
WebUI.setText(findTestObject('Object Repository/Page_BuatAkun/input_username'), uname)
WebUI.setText(findTestObject('Object Repository/Page_BuatAkun/input_password'), 'Siswa@123')
WebUI.setText(findTestObject('Object Repository/Page_BuatAkun/input_password_confirmation'), 'Siswa@123')
WebUI.click(findTestObject('Object Repository/Page_BuatAkun/btn_submit_buat_akun'))
WebUI.delay(1)
WebUI.waitForPageLoad(10)
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/siswa/notifikasi')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Notifikasi/btn_Cabut_Persetujuan_WA'))
WebUI.closeBrowser()
