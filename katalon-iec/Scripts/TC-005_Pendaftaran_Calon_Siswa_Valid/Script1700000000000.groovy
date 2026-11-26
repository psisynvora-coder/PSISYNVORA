import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/')
WebUI.click(findTestObject('Object Repository/Page_Navbar_Publik/btn_Daftar_Sekarang'))
WebUI.waitForPageLoad(10)
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_nama_lengkap'), 'Andi Pratama')
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_no_whatsapp'), '081234567890')
WebUI.selectOptionByValue(findTestObject('Object Repository/Page_Pendaftaran/select_jenjang_pendidikan'), 'SMA', false)
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_belum_pernah'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_hari_sen_rab_jum'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_waktu_1'))
WebUI.verifyElementNotChecked(findTestObject('Object Repository/Page_Pendaftaran/checkbox_whatsapp_consent'), 3)
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/btn_submit_pendaftaran'))
WebUI.delay(1)
WebUI.waitForPageLoad(10)
WebUI.verifyMatch(WebUI.getUrl(), '.*/buat-akun.*', true)
WebUI.verifyElementVisible(findTestObject('Object Repository/Common_Navigasi/alert_sukses'))
WebUI.closeBrowser()
