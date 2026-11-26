import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/pendaftaran')
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_belum_pernah'))
WebUI.verifyElementNotVisible(findTestObject('Object Repository/Page_Pendaftaran/div_tempat_kursus_wrapper'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_pernah'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Pendaftaran/div_tempat_kursus_wrapper'))
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_nama_lengkap'), 'Budi Kursus')
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_no_whatsapp'), '081234567899')
WebUI.selectOptionByValue(findTestObject('Object Repository/Page_Pendaftaran/select_jenjang_pendidikan'), 'SMA', false)
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_tempat_kursus_sebelumnya'), 'English First Parepare')
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_hari_sen_rab_jum'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_waktu_1'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/btn_submit_pendaftaran'))
WebUI.delay(1)
WebUI.waitForPageLoad(10)
WebUI.verifyMatch(WebUI.getUrl(), '.*/buat-akun.*', true)
WebUI.closeBrowser()
